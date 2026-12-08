<?php
  namespace FFP\Strategy;

  use League\Route\Route;
  use League\Route\Strategy\ApplicationStrategy;
  use Psr\Http\Message\ResponseInterface;
  use Psr\Http\Message\ServerRequestInterface;

  class WebStrategy extends ApplicationStrategy {
    public function invokeRouteCallable(Route $route, ServerRequestInterface $request): ResponseInterface {
      $callable = $route->getCallable($this->getContainer());
      $vars = $route->getVars();

      $reflection = is_array($callable)
        ? new \ReflectionMethod($callable[0], $callable[1])
        : new \ReflectionFunction($callable(...));

      $args = [];

      foreach ($reflection->getParameters() as $param) {
        $name = $param->getName();
        $type = $param->getType();

        if (array_key_exists($name, $vars)) {
          $value = $vars[$name];

          if (
            $type instanceof \ReflectionNamedType &&
            $type->isBuiltin()
          ) {
            $value = match ($type->getName()) {
              'int' => (int)$value,
              'float' => (float)$value,
              'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
              default => (string)$value,
            };
          }

          $args[] = $value;
        } else if (
          $type instanceof \ReflectionNamedType &&
          is_a($type->getName(), ServerRequestInterface::class, true)
        ) {
          $args[] = $request;
        } else if ($param->isDefaultValueAvailable()) {
          $args[] = $param->getDefaultValue();
        } else if ($param->allowsNull()) {
          $args[] = null;
        } else { throw new \InvalidArgumentException("Missing route parameter: {$name}"); }
      }

      $response = $reflection instanceof \ReflectionMethod
        ? $reflection->invokeArgs($callable[0], $args)
        : $reflection->invokeArgs($args);

      if (!$response instanceof ResponseInterface) { $response = new \Laminas\Diactoros\Response(); }

      return $this->decorateResponse($response);
    }
  }