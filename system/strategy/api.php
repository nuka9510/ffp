<?php
  namespace FFP\Strategy;

  use League\Route\Route;
  use League\Route\Strategy\JsonStrategy;
  use Psr\Http\Message\ResponseInterface;
  use Psr\Http\Message\ServerRequestInterface;

  class ApiStrategy extends JsonStrategy {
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

      if ($this->isJsonSerializable($response)) {
        $encodedBody = json_encode($response, $this->jsonFlags);
        $response = $this->responseFactory->createResponse();

        if (is_string($encodedBody)) {
            $response->getBody()->write($encodedBody);
        }
      } else if (!$response instanceof ResponseInterface) { $response = $this->responseFactory->createResponse(); }

      return $this->decorateResponse($response);
    }
  }