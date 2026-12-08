<?php
  namespace FFP\Route\Http;

  const ROUTER = new \League\Route\Router(),
  CONTAINER = new \League\Container\Container(),
  WEB_STRATEGY = new \FFP\Strategy\WebStrategy(),
  API_STRATEGY = new \FFP\Strategy\ApiStrategy(new \Laminas\Diactoros\ResponseFactory());

  CONTAINER->addShared(\FFP\App::class, $app);
  CONTAINER->delegate(new \League\Container\ReflectionContainer());

  WEB_STRATEGY->setContainer(CONTAINER);
  API_STRATEGY->setContainer(CONTAINER);

  ROUTER->setStrategy(WEB_STRATEGY);
?>