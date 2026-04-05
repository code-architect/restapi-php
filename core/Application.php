<?php

namespace Core;

class Application
{
    private static Application $instance;

    public Router  $router;
    public Request $request;

    public function __construct()
    {
        self::$instance = $this;
        $this->request  = new Request();
        $this->router   = new Router($this->request);
    }

    public static function getInstance(): Application
    {
        return self::$instance;
    }

    public function run(): void
    {
        echo $this->router->dispatch();
    }
}
