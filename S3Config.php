<?php

declare(strict_types=1);

namespace nova\plugin\s3;

use nova\framework\core\ConfigObject;

/**
 * S3 兼容存储配置（Cloudflare R2 / MinIO / AWS S3）。
 * 节点名 s3。全部填齐才视为启用。
 */
class S3Config extends ConfigObject
{
    /** API 端点，如 https://<accountid>.r2.cloudflarestorage.com */
    public string $endpoint = '';

    /** R2 用 auto；AWS 用区域名 */
    public string $region = 'auto';

    public string $access_key = '';

    public string $secret_key = '';

    public string $bucket = '';

    /**
     * 对象键前缀（存储目录），如 moon-store。
     * 最终 key = {path_prefix}/{业务前缀}/{文件名}；留空表示桶根。
     */
    public string $path_prefix = '';

    /** 公有访问根，如 https://cdn.example.com，无末尾斜杠 */
    public string $public_base_url = '';

    public function enabled(): bool
    {
        return $this->endpoint !== ''
            && $this->access_key !== ''
            && $this->secret_key !== ''
            && $this->bucket !== ''
            && $this->public_base_url !== '';
    }

    /**
     * 规范化存储目录：去首尾 /、折叠多余段、禁止 ..。
     * 非法时返回 null。
     */
    public static function normalizePathPrefix(string $raw): ?string
    {
        $parts = [];
        foreach (explode('/', str_replace('\\', '/', trim($raw))) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                return null;
            }
            $parts[] = $part;
        }

        return $parts === [] ? '' : implode('/', $parts);
    }
}
