<?php
  namespace FFP\Route\Http;

  const ROUTER = new \League\Route\Router(),
  CONTAINER = new \League\Container\Container(),
  WEB_STRATEGY = new \FFP\Strategies\WebStrategy(),
  API_STRATEGY = new \FFP\Strategies\ApiStrategy(
    new \Laminas\Diactoros\ResponseFactory(),
    \Laminas\Diactoros\Response\JsonResponse::DEFAULT_JSON_FLAGS | JSON_UNESCAPED_UNICODE
  );

  CONTAINER->addShared(\FFP\App::class, $app);
  CONTAINER->delegate(new \League\Container\ReflectionContainer());

  WEB_STRATEGY->setContainer(CONTAINER);
  API_STRATEGY->setContainer(CONTAINER);

  ROUTER->setStrategy(WEB_STRATEGY);
?>