<?php
  namespace FFP\Route\Cli;

  const ROUTER = new \League\Route\Router(),
  CONTAINER = new \League\Container\Container(),
  STRATEGY = new \League\Route\Strategy\ApplicationStrategy();

  CONTAINER->addShared(\FFP\App::class, $app);
  CONTAINER->delegate(new \League\Container\ReflectionContainer());

  STRATEGY->setContainer(CONTAINER);

  ROUTER->setStrategy(STRATEGY);

  ROUTER->get('/__session_gc', function () { session_gc(); });
?>