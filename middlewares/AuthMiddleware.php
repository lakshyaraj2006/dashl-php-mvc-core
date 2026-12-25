<?php

namespace dashl\phpmvc\middlewares;

use dashl\phpmvc\Application;
use dashl\phpmvc\exception\UnauthorizedException;
use dashl\phpmvc\middlewares\BaseMiddleware;

class AuthMiddleware extends BaseMiddleware
{
    public array $actions = [];

    public function __construct(array $actions = [])
    {
        $this->actions = $actions;
    }

    /**
     * @throws UnauthorizedException
     */
    public function execute(): void
    {
        if (Application::isGuest()) {
            if (empty($this->actions) || in_array(Application::$app->controller->action, $this->actions)) {
                throw new UnauthorizedException();
            }
        }
    }
}