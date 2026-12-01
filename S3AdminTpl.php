<?php

declare(strict_types=1);

namespace nova\plugin\s3;

use nova\framework\core\Instance;
use nova\framework\http\Request;
use nova\framework\http\Response;

use function nova\framework\route;

use nova\framework\route\Route;
use nova\plugin\login\AdminPageInterface;
use nova\plugin\tpl\ViewResponse;

class S3AdminTpl extends Instance implements AdminPageInterface
{
    public const CONFIG_TPL = ROOT_PATH . DS . 'nova' . DS . 'plugin' . DS . 's3' . DS . 'tpl' . DS . 'config';

    public function registerRouter(string $model, string $controller): void
    {
        $default = route($model, $controller, 'init');
        Route::getInstance()
            ->get('/s3/config', $default);
    }

    public function route(ViewResponse $view, Request $request): ?Response
    {
        if ($request->getPath() !== '/s3/config') {
            return null;
        }

        return $view->asTpl(self::CONFIG_TPL);
    }

    public function menu(): array
    {
        return [
            'title' => '对象存储',
            'icon' => 'cloud',
            'url' => '/s3/config',
            'pjax' => true,
        ];
    }
}
