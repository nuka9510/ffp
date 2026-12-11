<?php
  namespace FFP\Strategies;

  use League\Route\Route;
  use League\Route\Strategy\ApplicationStrategy;
  use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};

  class WebStrategy extends ApplicationStrategy {
    use \FFP\Traits\Strategy;

    public function invokeRouteCallable(Route $route, ServerRequestInterface $request): ResponseInterface {
      $response = $this->____invokeCallable($route, $request);

      if (!$response instanceof ResponseInterface) { $response = new \Laminas\Diactoros\Response(); }

      return $this->decorateResponse($response);
    }
  }