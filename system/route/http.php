<?php
  namespace FFP\Route\Http;

  const ROUTER = new \League\Route\Router(),
  CONTAINER = new \League\Container\Container(),
  WEB_STRATEGY = new \League\Route\Strategy\ApplicationStrategy(),
  API_STRATEGY = new \League\Route\Strategy\JsonStrategy(new \Laminas\Diactoros\ResponseFactory());

  CONTAINER
    ->add(\FFP\Core\Controller::class)
    ->addArgument($app);

  WEB_STRATEGY->setContainer(CONTAINER);

  ROUTER->setStrategy(WEB_STRATEGY);
?>