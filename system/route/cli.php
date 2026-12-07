<?php
  namespace FFP\Route\Cli;

  const ROUTER = new \League\Route\Router(),
  CONTAINER = new \League\Container\Container(),
  STRATEGY = new \League\Route\Strategy\ApplicationStrategy();

  CONTAINER
    ->add(\FFP\Core\Controller::class)
    ->addArgument($app);

  STRATEGY->setContainer(CONTAINER);

  ROUTER->setStrategy(STRATEGY);

  ROUTER->get('/__session_gc', function (\Psr\Http\Message\ServerRequestInterface $request) { session_gc(); });
?>