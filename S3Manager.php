<?php

declare(strict_types=1);

namespace nova\plugin\s3;

use nova\framework\core\StaticRegister;
use nova\framework\route\RouteTrait;
use nova\plugin\login\AdminPage;
use nova\plugin\login\route\Permission;

/**
 * S3 插件启动：后台配置页 + API。
 */
class S3Manager extends StaticRegister
{
    use RouteTrait;

    public function __construct()
    {
        $this->controllerNamespace = 'nova\\plugin\\s3\\controller\\';
        $this->registerRoutes();
    }

    private function registerRoutes(): void
    {
        $this->getOrPost('/s3/api/config', $this->map('config', 'config'));
        $this->post('/s3/api/test', $this->map('config', 'test'));
    }

    public static function registerInfo(): void
    {
        Permission::getInstance()->registerPermissions('对象存储', 's3_manage', [
            'GET /s3/config',
            'ANY /s3/api*',
        ]);

        self::getInstance()->bindPrefixDispatch('/s3');
        AdminPage::bind(S3AdminTpl::getInstance());
    }
}
