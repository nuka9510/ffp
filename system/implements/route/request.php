<?php
  namespace FFP\Implements\Route;

  /**
   * @property-read \FFP\App $context
   * @property-read \Psr\Http\Message\ServerRequestInterface $request
   */
  abstract class Request implements \FFP\Interfaces\Route\Request {
    private \FFP\App $_app;

    private \Psr\Http\Message\ServerRequestInterface $_request;

    public function __get(string $name) {
      return match ($name) {
        'context' => $this->_app,
        'request' => $this->_request,
        default => null,
      };
    }

    public function __construct(\FFP\App $app) {
      $this->_app = $app;
      $this->_request = $app->request;
    }

    public function getParams(): array { return array(); }

    public function getReferer(): ?string {
      $server = $this->_request->getServerParams();

      $referer = $server['HTTP_REFERER'] ?? null;

      if (isset($referer)) {
        $host = parse_url($referer, PHP_URL_HOST);
        $port = parse_url($referer, PHP_URL_PORT);
        $path = $this->____convertPath(parse_url($referer, PHP_URL_PATH) ?? '');

        $port = isset($port) ? ":{$port}" : '';

        if ($path !== '') { $path = "/{$path}"; }

        $referer = "{$host}{$port}{$path}";
      }

      return $referer;
    }

    public function getClientIp(): ?string {
      $server = $this->_request->getServerParams();

      return $server['HTTP_X_FORWARDED_FOR'] ?? $server['REMOTE_ADDR'] ?? null;
    }

    public function getServerParams(): array { return $this->_request->getServerParams(); }

    public function getCookieParams(): array { return $this->_request->getCookieParams(); }

    public function withCookieParams(array $cookies): \Psr\Http\Message\ServerRequestInterface { return $this->_request->withCookieParams($cookies); }

    public function getQueryParams(): array { return $this->_request->getQueryParams(); }

    public function withQueryParams(array $query): \Psr\Http\Message\ServerRequestInterface { return $this->_request->withQueryParams($query); }

    public function getUploadedFiles(): array { return $this->_request->getUploadedFiles(); }

    public function withUploadedFiles(array $uploadedFiles): \Psr\Http\Message\ServerRequestInterface { return $this->_request->withUploadedFiles($uploadedFiles); }

    public function getParsedBody() { return $this->_request->getParsedBody(); }

    public function withParsedBody($data): \Psr\Http\Message\ServerRequestInterface { return $this->_request->withParsedBody($data); }

    public function getAttributes(): array { return $this->_request->getAttributes(); }

    public function getAttribute(string $name, $default = null) { return $this->_request->getAttribute($name, $default); }

    public function withAttribute(string $name, $value): \Psr\Http\Message\ServerRequestInterface { return $this->_request->withAttribute($name, $value); }

    public function withoutAttribute(string $name): \Psr\Http\Message\ServerRequestInterface { return $this->_request->withoutAttribute($name); }

    public function getRequestTarget(): string { return $this->_request->getRequestTarget(); }

    public function withRequestTarget(string $requestTarget): \Psr\Http\Message\RequestInterface { return $this->_request->withRequestTarget($requestTarget); }

    public function getMethod(): string { return $this->_request->getMethod(); }

    public function withMethod(string $method): \Psr\Http\Message\RequestInterface { return $this->_request->withMethod($method); }

    public function getUri(): \Psr\Http\Message\UriInterface { return $this->_request->getUri(); }

    public function withUri(\Psr\Http\Message\UriInterface $uri, bool $preserveHost = false): \Psr\Http\Message\RequestInterface { return $this->_request->withUri($uri, $preserveHost); }

    public function getProtocolVersion(): string { return $this->_request->getProtocolVersion(); }

    public function withProtocolVersion(string $version): \Psr\Http\Message\MessageInterface { return $this->_request->withProtocolVersion($version); }

    public function getHeaders(): array { return $this->_request->getHeaders(); }

    public function hasHeader(string $name): bool { return $this->_request->hasHeader($name); }

    public function getHeader(string $name): array { return $this->_request->getHeader($name); }

    public function getHeaderLine(string $name): string { return $this->_request->getHeaderLine($name); }

    public function withHeader(string $name, $value): \Psr\Http\Message\MessageInterface { return $this->_request->withHeader($name, $value); }

    public function withAddedHeader(string $name, $value): \Psr\Http\Message\MessageInterface { return $this->_request->withAddedHeader($name, $value); }

    public function withoutHeader(string $name): \Psr\Http\Message\MessageInterface { return $this->_request->withoutHeader($name); }

    public function getBody(): \Psr\Http\Message\StreamInterface { return $this->_request->getBody(); }

    public function withBody(\Psr\Http\Message\StreamInterface $body): \Psr\Http\Message\MessageInterface { return $this->_request->withBody($body); }

    protected function ____convertPath(string $path): string { return preg_replace('/^\/|\/$/', '', $path); }
  }
?>