<?php
  namespace FFP\Traits;

  use League\Route\Route;
  use Psr\Http\Message\ServerRequestInterface;

  trait Strategy {
    protected function ____invokeCallable(Route $route, ServerRequestInterface $request): mixed {
      $callable = $route->getCallable($this->getContainer());
      $vars = $route->getVars();

      $reflection = is_array($callable)
        ? new \ReflectionMethod($callable[0], $callable[1])
        : new \ReflectionFunction($callable(...));

      $args = array();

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
              'int' => \FFP\Enums\Val\Type::INT->setType($value),
              'float' => \FFP\Enums\Val\Type::FLOAT->setType($value),
              'bool' => \FFP\Enums\Val\Type::BOOL->setType($value),
              default => \FFP\Enums\Val\Type::STRING->setType($value),
            };
          }

          if ($value === null) {
            if ($param->isDefaultValueAvailable()) {
              $value = $param->getDefaultValue();
            } else if (!$param->allowsNull()) {
              throw new \InvalidArgumentException("Invalid route parameter: {$name}");
            }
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

      return $reflection instanceof \ReflectionMethod
        ? $reflection->invokeArgs($callable[0], $args)
        : $reflection->invokeArgs($args);
    }
  }
?>