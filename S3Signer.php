<?php

declare(strict_types=1);

namespace nova\plugin\s3;

/**
 * AWS Signature Version 4（纯函数，便于单测）。
 */
final class S3Signer
{
    public const UNSIGNED_PAYLOAD = 'UNSIGNED-PAYLOAD';

    /**
     * @param array<string,string> $headers 已含 Host；可含 Content-Type 等
     * @return array<string,string> 补齐 x-amz-* 与 Authorization 后的完整请求头
     */
    public static function sign(
        string $method,
        string $canonicalUri,
        string $query,
        array $headers,
        string $payloadHash,
        string $accessKey,
        string $secretKey,
        string $region,
        string $service,
        int $timestamp
    ): array {
        $amzDate = gmdate('Ymd\THis\Z', $timestamp);
        $dateStamp = gmdate('Ymd', $timestamp);
        $headers['x-amz-date'] = $amzDate;
        $headers['x-amz-content-sha256'] = $payloadHash;

        $normalized = [];
        foreach ($headers as $k => $v) {
            $normalized[strtolower(trim((string)$k))] = trim((string)$v);
        }
        ksort($normalized);

        $canonicalHeaders = '';
        $signedHeaderNames = [];
        foreach ($normalized as $k => $v) {
            $canonicalHeaders .= $k . ':' . $v . "\n";
            $signedHeaderNames[] = $k;
        }
        $signedHeaders = implode(';', $signedHeaderNames);

        $canonicalRequest = implode("\n", [
            strtoupper($method),
            $canonicalUri,
            $query,
            $canonicalHeaders,
            $signedHeaders,
            $payloadHash,
        ]);

        $credentialScope = $dateStamp . '/' . $region . '/' . $service . '/aws4_request';
        $stringToSign = implode("\n", [
            'AWS4-HMAC-SHA256',
            $amzDate,
            $credentialScope,
            hash('sha256', $canonicalRequest),
        ]);

        $signingKey = self::signingKey($secretKey, $dateStamp, $region, $service);
        $signature = hash_hmac('sha256', $stringToSign, $signingKey);

        $headers['Authorization'] = 'AWS4-HMAC-SHA256 Credential='
            . $accessKey . '/' . $credentialScope
            . ', SignedHeaders=' . $signedHeaders
            . ', Signature=' . $signature;

        return $headers;
    }

    public static function signingKey(string $secretKey, string $dateStamp, string $region, string $service): string
    {
        $kDate = hash_hmac('sha256', $dateStamp, 'AWS4' . $secretKey, true);
        $kRegion = hash_hmac('sha256', $region, $kDate, true);
        $kService = hash_hmac('sha256', $service, $kRegion, true);

        return hash_hmac('sha256', 'aws4_request', $kService, true);
    }

    /**
     * 对 object key 做 S3 规范 URI 编码（保留 /）。
     */
    public static function encodeKey(string $key): string
    {
        $key = ltrim(str_replace('\\', '/', $key), '/');
        if ($key === '') {
            return '';
        }
        $parts = explode('/', $key);
        $out = [];
        foreach ($parts as $part) {
            $out[] = rawurlencode($part);
        }

        return implode('/', $out);
    }

    public static function canonicalUri(string $bucket, string $key): string
    {
        $encodedKey = self::encodeKey($key);
        if ($encodedKey === '') {
            return '/' . rawurlencode($bucket);
        }

        return '/' . rawurlencode($bucket) . '/' . $encodedKey;
    }
}
