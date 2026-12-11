<?php
  namespace FFP\Route\Cli;

  const ROUTER = new \League\Route\Router(),
  CONTAINER = new \League\Container\Container(),
  CLI_STRATEGY = new \FFP\Strategies\CliStrategy();

  CONTAINER->addShared(\FFP\App::class, $app);
  CONTAINER->delegate(new \League\Container\ReflectionContainer());

  CLI_STRATEGY->setContainer(CONTAINER);

  ROUTER->setStrategy(CLI_STRATEGY);

  ROUTER->get(
    '/__session_gc',
    function (\Psr\Http\Message\ServerRequestInterface $request) {
      session_gc();
      session_destroy();
    }
  );
?>