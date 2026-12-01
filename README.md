# nova-s3

手写极简 S3 兼容客户端（AWS SigV4），无 AWS SDK。

支持：`PutObject` / `GetObject` / `DeleteObject` / `HeadObject` / 公有 URL。

## Cloudflare R2

1. R2 → 管理 API 令牌 → 记下 Access Key ID / Secret Access Key  
2. 桶设为**公开**，并绑自定义域名（或用 R2.dev 子域）  
3. 后台「系统 → 对象存储」填写并「测试连接」；或直接写 `config.php`：

```php
's3' => [
    'endpoint' => 'https://<ACCOUNT_ID>.r2.cloudflarestorage.com',
    'region' => 'auto',
    'access_key' => '',
    'secret_key' => '',
    'bucket' => 'ap-storage',
    'path_prefix' => 'moon-store', // 可选；最终 key = moon-store/fonts/...
    'public_base_url' => 'https://cdn.example.com', // 无末尾 /
],
```

字段不全时插件视为未启用，业务保持本地盘。`path_prefix` 可选，不参与 enabled 判断。

后台路由：`/s3/config`（页面）、`/s3/api/config`、`/s3/api/test`。需在 `framework_start` 注册 `nova\plugin\s3\S3Manager`。

## 用法

```php
use nova\plugin\s3\S3Client;

$s3 = new S3Client();
if ($s3->enabled()) {
    $s3->putObject('fonts/f_xxx.ttf', '/path/to/file.ttf', 'font/ttf');
    $url = $s3->publicUrl('fonts/f_xxx.ttf');
}
```

## 安装

```bash
php nova.phar plugin add s3
# 或 submodule：NovaPHPOrg/nova-s3 → src/nova/plugin/s3
```
