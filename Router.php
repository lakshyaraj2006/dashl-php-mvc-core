<?php

namespace dashl\phpmvc;

use dashl\phpmvc\exception\NotFoundException;

class Router {
    protected array $routes = [];
    public Request $request;
    public Response $response;
    public string $layout = 'main';

    public function __construct(Request $request, Response $response)
    {
        $this->request = $request;
        $this->response = $response;
    }

    public function get(string $path, mixed $callback)
    {
        $this->routes['get'][$path] = $callback;    
    }

    public function post(string $path, mixed $callback)
    {
        $this->routes['post'][$path] = $callback;    
    }

    /**
     * @throws NotFoundException
     */
    public function resolve() {
        $path = $this->request->getPath();
        $method = $this->request->method();

        $callback = $this->routes[$method][$path] ?? false;

        if ($callback === false) {
            $this->response->sendStatusCode(404);
            throw new NotFoundException();
        }

        if (is_string($callback)) {
            return Application::$app->view->renderView($callback);
        }

        if (is_array($callback)) {
            $controller = new $callback[0]();
            Application::$app->setController($controller);
            $controller->action = $callback[1];

            foreach ($controller->getMiddlewares() as $middleware) {
                $middleware->execute();
            }

            $callback[0] = $controller;
        }

        return call_user_func($callback, $this->request, $this->response);
    }
}

?>