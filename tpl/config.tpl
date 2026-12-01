<title id="title">对象存储 - {$title}</title>
<style id="style">
    .action-buttons {
        display: flex;
        justify-content: flex-end;
        gap: 8px;
        flex-wrap: wrap;
    }
    .config-hint {
        color: var(--mdui-color-on-surface-variant);
        font-size: 14px;
        line-height: 1.6;
        margin-bottom: 16px;
    }
    .config-status {
        font-size: 14px;
        margin-bottom: 12px;
    }
</style>

<div id="container" class="container p-4">
    <div class="row col-space16">
        <div class="col-xs12 title-large center-vertical mb-4">
            <mdui-icon name="cloud" class="mr-2"></mdui-icon>
            <span>对象存储（S3 / R2）</span>
        </div>
        <div class="col-xs12">
            <div class="config-hint">
                用于字体/主题最终文件分发。全部填齐后启用；留空则继续走本地盘。
                Cloudflare R2：endpoint 填 <code>https://&lt;ACCOUNT_ID&gt;.r2.cloudflarestorage.com</code>，region 填 <code>auto</code>，桶需公开并绑定自定义域名。
            </div>
            <div class="config-status" id="s3Status"></div>
            <form class="row col-space16" id="s3Form">
                <div class="col-md12">
                    <mdui-text-field
                        label="API Endpoint"
                        name="endpoint"
                        variant="outlined"
                        helper="例如 https://xxxx.r2.cloudflarestorage.com"
                    ></mdui-text-field>
                </div>
                <div class="col-md6">
                    <mdui-text-field
                        label="Region"
                        name="region"
                        variant="outlined"
                        helper="R2 填 auto"
                    ></mdui-text-field>
                </div>
                <div class="col-md6">
                    <mdui-text-field
                        label="Bucket"
                        name="bucket"
                        variant="outlined"
                    ></mdui-text-field>
                </div>
                <div class="col-md6">
                    <mdui-text-field
                        label="Access Key"
                        name="access_key"
                        variant="outlined"
                    ></mdui-text-field>
                </div>
                <div class="col-md6">
                    <mdui-text-field
                        label="Secret Key"
                        name="secret_key"
                        type="password"
                        variant="outlined"
                    ></mdui-text-field>
                </div>
                <div class="col-md12">
                    <mdui-text-field
                        label="公有访问域名"
                        name="public_base_url"
                        variant="outlined"
                        helper="例如 https://cdn.example.com，无末尾斜杠"
                    ></mdui-text-field>
                </div>
                <div class="col-md12 action-buttons">
                    <mdui-button id="testS3" icon="network_check" variant="tonal" type="button">
                        测试连接
                    </mdui-button>
                    <mdui-button id="saveS3" icon="save" type="submit">
                        保存配置
                    </mdui-button>
                </div>
            </form>
        </div>
    </div>
</div>

<script id="script" src="/s3/static/js/config.js?v={$__v}"></script>
