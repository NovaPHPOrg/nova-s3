<?php

declare(strict_types=1);

namespace nova\plugin\s3\controller;

use nova\framework\http\Response;
use nova\plugin\login\controller\BaseAPIController;
use nova\plugin\s3\S3Client;
use nova\plugin\s3\S3Config;
use nova\plugin\s3\S3Exception;
use Throwable;

class Config extends BaseAPIController
{
    public function config(): Response
    {
        $cfg = new S3Config();

        if ($this->request->isGet()) {
            return Response::asJson([
                'code' => 200,
                'data' => [
                    'endpoint' => $cfg->endpoint,
                    'region' => $cfg->region,
                    'access_key' => $cfg->access_key,
                    'secret_key' => $cfg->secret_key,
                    'bucket' => $cfg->bucket,
                    'path_prefix' => $cfg->path_prefix,
                    'public_base_url' => $cfg->public_base_url,
                    'enabled' => $cfg->enabled(),
                ],
            ]);
        }

        $endpoint = trim((string)$this->request->post('endpoint', ''));
        $region = trim((string)$this->request->post('region', 'auto'));
        $accessKey = trim((string)$this->request->post('access_key', ''));
        $secretKey = (string)$this->request->post('secret_key', '');
        $bucket = trim((string)$this->request->post('bucket', ''));
        $pathPrefix = S3Config::normalizePathPrefix((string)$this->request->post('path_prefix', ''));
        $publicBase = rtrim(trim((string)$this->request->post('public_base_url', '')), '/');

        if ($pathPrefix === null) {
            return Response::asJson(['code' => 400, 'msg' => '存储目录不合法']);
        }
        if ($endpoint !== '' && !preg_match('#^https?://#i', $endpoint)) {
            return Response::asJson(['code' => 400, 'msg' => 'endpoint 必须以 http:// 或 https:// 开头']);
        }
        if ($publicBase !== '' && !preg_match('#^https?://#i', $publicBase)) {
            return Response::asJson(['code' => 400, 'msg' => '公有访问域名必须以 http:// 或 https:// 开头']);
        }

        $cfg->endpoint = rtrim($endpoint, '/');
        $cfg->region = $region !== '' ? $region : 'auto';
        $cfg->access_key = $accessKey;
        $cfg->secret_key = $secretKey;
        $cfg->bucket = $bucket;
        $cfg->path_prefix = $pathPrefix;
        $cfg->public_base_url = $publicBase;

        return Response::asJson([
            'code' => 200,
            'msg' => '对象存储配置已保存',
            'data' => ['enabled' => $cfg->enabled()],
        ]);
    }

    /**
     * 用当前表单值探测：Put 探针 → Head → Delete。不必先保存。
     */
    public function test(): Response
    {
        $endpoint = rtrim(trim((string)$this->request->post('endpoint', '')), '/');
        $region = trim((string)$this->request->post('region', 'auto'));
        $accessKey = trim((string)$this->request->post('access_key', ''));
        $secretKey = (string)$this->request->post('secret_key', '');
        $bucket = trim((string)$this->request->post('bucket', ''));
        $pathPrefix = S3Config::normalizePathPrefix((string)$this->request->post('path_prefix', ''));
        $publicBase = rtrim(trim((string)$this->request->post('public_base_url', '')), '/');

        if ($pathPrefix === null) {
            return Response::asJson(['code' => 400, 'msg' => '存储目录不合法']);
        }
        if ($endpoint === '' || $accessKey === '' || $secretKey === '' || $bucket === '' || $publicBase === '') {
            return Response::asJson(['code' => 400, 'msg' => '请先填齐 endpoint / 密钥 / bucket / 公有域名']);
        }
        if (!preg_match('#^https?://#i', $endpoint) || !preg_match('#^https?://#i', $publicBase)) {
            return Response::asJson(['code' => 400, 'msg' => 'endpoint 与公有域名必须以 http(s):// 开头']);
        }

        $tmp = tempnam(sys_get_temp_dir(), 's3p');
        if ($tmp === false) {
            return Response::asJson(['code' => 500, 'msg' => '无法创建临时文件']);
        }
        file_put_contents($tmp, 'moon-store-s3-probe');
        $key = '.moon-store-s3-probe';

        try {
            $client = S3Client::with([
                'endpoint' => $endpoint,
                'region' => $region !== '' ? $region : 'auto',
                'access_key' => $accessKey,
                'secret_key' => $secretKey,
                'bucket' => $bucket,
                'path_prefix' => $pathPrefix,
                'public_base_url' => $publicBase,
            ]);
            $client->putObject($key, $tmp, 'text/plain');
            if (!$client->headObject($key)) {
                throw new S3Exception('Put 成功但 Head 未找到对象');
            }
            $client->deleteObject($key);
            $url = $client->publicUrl($key);

            return Response::asJson([
                'code' => 200,
                'msg' => '连接成功，公有 URL 形如：' . $url,
            ]);
        } catch (S3Exception $e) {
            return Response::asJson(['code' => 400, 'msg' => '连接失败：' . $e->getMessage()]);
        } catch (Throwable $e) {
            return Response::asJson(['code' => 400, 'msg' => '连接失败：' . $e->getMessage()]);
        } finally {
            @unlink($tmp);
        }
    }
}
