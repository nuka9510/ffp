<?php
  namespace FFP\Strategies;

  use League\Route\Http;
  use League\Route\Route;
  use League\Route\Strategy\JsonStrategy;
  use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
  use Psr\Http\Server\{MiddlewareInterface, RequestHandlerInterface};
  use Throwable;

  class ApiStrategy extends JsonStrategy {
    use \FFP\Traits\Strategy;

    public function invokeRouteCallable(Route $route, ServerRequestInterface $request): ResponseInterface {
      $response = $this->____invokeCallable($route, $request);

      if ($this->isJsonSerializable($response)) {
        $encodedBody = json_encode($response, $this->jsonFlags);
        $response = $this->responseFactory->createResponse();

        if (is_string($encodedBody)) { $response->getBody()->write($encodedBody); }
      } else if (!$response instanceof ResponseInterface) { $response = $this->responseFactory->createResponse(); }

      return $this->decorateResponse($response);
    }

    public function getThrowableHandler(): MiddlewareInterface {
      return new class ($this->responseFactory->createResponse(), $this->jsonFlags) implements MiddlewareInterface {
        public function __construct(protected readonly ResponseInterface $response, protected readonly int $jsonFlags) {}

        public function process(
          ServerRequestInterface $request,
          RequestHandlerInterface $handler,
        ): ResponseInterface {
          try {
            return $handler->handle($request);
          } catch (Throwable $exception) {
            $status = 500;
            $reason = '';
            $response = $this->response;

            \FFP\Logger::error(strval($exception));

            if ($exception instanceof Http\Exception) { return $exception->buildJsonResponse($response); }

            if ($exception instanceof \FFP\Interfaces\Response\Error) {
              $status = ($exception->status ?? \FFP\Enums\Response\Status::INTERNAL_SERVER_ERROR)->value;
              $reason = $exception->getMessage();
            }

            $body = json_encode(
              [
                'status_code' => $status,
                'reason_phrase' => $reason
              ],
              $this->jsonFlags
            );

            if (is_string($body)) { $response->getBody()->write($body); }

            $response = $response->withAddedHeader('content-type', 'application/json');
            $reasonPhrase = strtok($reason, "\n");

            return $response->withStatus($status, is_string($reasonPhrase) ? $reasonPhrase : '');
          }
        }
      };
    }
  }