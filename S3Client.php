<?php

declare(strict_types=1);

namespace nova\plugin\s3;

/**
 * 极简 S3 兼容客户端：Put / Get / Delete / Head + 公有 URL。
 * path-style：{endpoint}/{bucket}/{key}。大文件 Put 走 curl 流，不整文件进内存。
 */
final class S3Client
{
    private string $endpoint;
    private string $region;
    private string $accessKey;
    private string $secretKey;
    private string $bucket;
    private string $pathPrefix;
    private string $publicBaseUrl;

    public function __construct(?S3Config $config = null)
    {
        $c = $config ?? new S3Config();
        $this->apply(
            $c->endpoint,
            $c->region,
            $c->access_key,
            $c->secret_key,
            $c->bucket,
            $c->path_prefix,
            $c->public_base_url
        );
    }

    /**
     * 用临时参数构造（测试连接用），不碰 ConfigObject，避免误写回配置文件。
     *
     * @param array{endpoint?:string,region?:string,access_key?:string,secret_key?:string,bucket?:string,path_prefix?:string,public_base_url?:string} $opts
     */
    public static function with(array $opts): self
    {
        $self = (new \ReflectionClass(self::class))->newInstanceWithoutConstructor();
        $self->apply(
            (string)($opts['endpoint'] ?? ''),
            (string)($opts['region'] ?? 'auto'),
            (string)($opts['access_key'] ?? ''),
            (string)($opts['secret_key'] ?? ''),
            (string)($opts['bucket'] ?? ''),
            (string)($opts['path_prefix'] ?? ''),
            (string)($opts['public_base_url'] ?? '')
        );

        return $self;
    }

    private function apply(
        string $endpoint,
        string $region,
        string $accessKey,
        string $secretKey,
        string $bucket,
        string $pathPrefix,
        string $publicBaseUrl
    ): void {
        $this->endpoint = rtrim($endpoint, '/');
        $this->region = $region !== '' ? $region : 'auto';
        $this->accessKey = $accessKey;
        $this->secretKey = $secretKey;
        $this->bucket = $bucket;
        $normalized = S3Config::normalizePathPrefix($pathPrefix);
        $this->pathPrefix = $normalized ?? '';
        $this->publicBaseUrl = rtrim($publicBaseUrl, '/');
    }

    /** 业务 key 加上配置的存储目录前缀 */
    public function resolveKey(string $key): string
    {
        $key = ltrim(str_replace('\\', '/', $key), '/');
        if ($this->pathPrefix === '') {
            return $key;
        }
        if ($key === '') {
            return $this->pathPrefix;
        }

        return $this->pathPrefix . '/' . $key;
    }

    public function enabled(): bool
    {
        return $this->endpoint !== ''
            && $this->accessKey !== ''
            && $this->secretKey !== ''
            && $this->bucket !== ''
            && $this->publicBaseUrl !== '';
    }

    public function publicUrl(string $key): string
    {
        if (!$this->enabled()) {
            return '';
        }
        $encoded = S3Signer::encodeKey($this->resolveKey($key));
        if ($encoded === '') {
            return $this->publicBaseUrl;
        }

        return $this->publicBaseUrl . '/' . $encoded;
    }

    public function putObject(string $key, string $localPath, string $contentType = 'application/octet-stream'): void
    {
        $this->requireEnabled();
        if (!is_file($localPath) || !is_readable($localPath)) {
            throw new S3Exception('本地文件不可读: ' . $localPath);
        }
        $size = filesize($localPath);
        if ($size === false || $size < 0) {
            throw new S3Exception('无法读取文件大小: ' . $localPath);
        }
        $fp = fopen($localPath, 'rb');
        if ($fp === false) {
            throw new S3Exception('无法打开文件: ' . $localPath);
        }
        try {
            $this->request('PUT', $this->resolveKey($key), [
                'Content-Type' => $contentType !== '' ? $contentType : 'application/octet-stream',
                'Content-Length' => (string)$size,
            ], S3Signer::UNSIGNED_PAYLOAD, $fp, (int)$size);
        } finally {
            fclose($fp);
        }
    }

    public function getObject(string $key, string $destPath): void
    {
        $this->requireEnabled();
        $dir = dirname($destPath);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new S3Exception('无法创建目录: ' . $dir);
        }
        $tmp = $destPath . '.tmp.' . getmypid() . '.' . bin2hex(random_bytes(4));
        $fp = fopen($tmp, 'wb');
        if ($fp === false) {
            throw new S3Exception('无法写入临时文件: ' . $tmp);
        }
        try {
            $this->request('GET', $this->resolveKey($key), [], S3Signer::UNSIGNED_PAYLOAD, null, 0, $fp);
            fclose($fp);
            $fp = null;
            if (!is_file($tmp) || filesize($tmp) === false) {
                throw new S3Exception('下载结果无效: ' . $key);
            }
            if (!@rename($tmp, $destPath)) {
                throw new S3Exception('落盘失败: ' . $destPath);
            }
            @chmod($destPath, 0644);
        } catch (S3Exception $e) {
            if (is_resource($fp)) {
                fclose($fp);
            }
            @unlink($tmp);
            throw $e;
        }
    }

    public function deleteObject(string $key): void
    {
        $this->requireEnabled();
        $code = $this->request('DELETE', $this->resolveKey($key), [], S3Signer::UNSIGNED_PAYLOAD);
        if ($code >= 400 && $code !== 404) {
            throw new S3Exception('DeleteObject 失败 HTTP ' . $code . ': ' . $key);
        }
    }

    public function headObject(string $key): bool
    {
        if (!$this->enabled()) {
            return false;
        }
        $code = $this->request('HEAD', $this->resolveKey($key), [], S3Signer::UNSIGNED_PAYLOAD);

        return $code >= 200 && $code < 300;
    }

    private function requireEnabled(): void
    {
        if (!$this->enabled()) {
            throw new S3Exception('S3 未配置完整（endpoint/bucket/密钥/public_base_url）');
        }
    }

    /**
     * @param resource|null $bodyIn  PUT 时的可读流
     * @param resource|null $bodyOut GET 时的可写流
     */
    private function request(
        string $method,
        string $key,
        array $extraHeaders,
        string $payloadHash,
        $bodyIn = null,
        int $bodySize = 0,
        $bodyOut = null
    ): int {
        $parts = parse_url($this->endpoint);
        if ($parts === false || empty($parts['host'])) {
            throw new S3Exception('无效 endpoint: ' . $this->endpoint);
        }
        $host = $parts['host'];
        if (!empty($parts['port'])) {
            $host .= ':' . $parts['port'];
        }

        $canonicalUri = S3Signer::canonicalUri($this->bucket, $key);
        $url = $this->endpoint . $canonicalUri;

        $headers = array_merge([
            'Host' => $host,
        ], $extraHeaders);

        $signed = S3Signer::sign(
            $method,
            $canonicalUri,
            '',
            $headers,
            $payloadHash,
            $this->accessKey,
            $this->secretKey,
            $this->region,
            's3',
            time()
        );

        $curlHeaders = [];
        foreach ($signed as $name => $value) {
            $curlHeaders[] = $name . ': ' . $value;
        }

        $ch = curl_init($url);
        if ($ch === false) {
            throw new S3Exception('curl_init 失败');
        }

        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $curlHeaders);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, $bodyOut === null);
        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 600);

        if ($bodyIn !== null) {
            curl_setopt($ch, CURLOPT_UPLOAD, true);
            curl_setopt($ch, CURLOPT_INFILE, $bodyIn);
            curl_setopt($ch, CURLOPT_INFILESIZE, $bodySize);
        }
        if ($bodyOut !== null) {
            curl_setopt($ch, CURLOPT_FILE, $bodyOut);
        }
        if (strtoupper($method) === 'HEAD') {
            curl_setopt($ch, CURLOPT_NOBODY, true);
        }

        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0) {
            throw new S3Exception('S3 请求网络错误: ' . $error);
        }

        if ($method === 'HEAD' || $method === 'DELETE') {
            return $code;
        }
        if ($code < 200 || $code >= 300) {
            $body = is_string($raw) ? substr($raw, 0, 500) : '';
            throw new S3Exception('S3 ' . $method . ' 失败 HTTP ' . $code . ($body !== '' ? ': ' . $body : ''));
        }

        return $code;
    }
}
