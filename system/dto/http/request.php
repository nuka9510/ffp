<?php
  namespace FFP\DTO\Http;

  /**
   * @property-read \FFP\App $context
   * @property-read \Psr\Http\Message\ServerRequestInterface $request
   */
  class Request extends \FFP\Implements\Route\Request {
    private array $_params;

    public function __get(string $name) {
      return match ($name) {
        'context' => parent::__get('context'),
        'request' => parent::__get('request'),
        default => null,
      };
    }

    public function __construct(\FFP\App $app) {
      parent::__construct($app);

      $this->__setParams();
    }

    public function getParams(): array { return $this->_params; }

    private function __setParams() {
      $params = array();

      switch (strtoupper($this->request->getMethod())) {
        case 'GET':
          $params = $this->request->getQueryParams();

          $this->__setParamsNull($params);

          break;
        case 'POST':
          $contentType = strtolower($this->request->getHeaderLine('Content-Type'));

          if (str_contains($contentType, 'application/json')) {
            $params = json_decode(strval($this->request->getBody()), true);

            if (!is_array($params)) { $params = array(); }
          } else {
            $params = $this->request->getParsedBody() ?? array();

            $this->__setParamsNull($params);
          }

          break;
        case 'HEAD':
        case 'OPTIONS':
        case 'PUT':
        case 'PATCH':
        case 'DELETE':
          $body = strval($this->request->getBody());
          $contentType = strtolower($this->request->getHeaderLine('Content-Type'));

          if (str_contains($contentType, 'application/json')) {
            $params = json_decode($body, true);

            if (!is_array($params)) { $params = array(); }
          } else if (str_contains($contentType, 'application/x-www-form-urlencoded')) {
            parse_str($body, $params);

            $this->__setParamsNull($params);
          }

          break;
      }

      $this->_params = $params;
    }

    private function __setParamsNull(array &$params) {
      foreach ($params as $pi => &$p) {
        if (is_array($p)) {
          $this->__setParamsNull($p);
        } else { $p = ($p === '') ? null : $p; }
      }
    }

    // public function __construct(\FFP\App $app) {
    //   parent::__construct($app);

    //   try {
    //     $method = \FFP\Enums\Route\Method::from($_SERVER['REQUEST_METHOD']);
    //     $scheme = $this->____getScheme();
    //     $host = $_SERVER['HTTP_HOST'];
    //     $path = $this->____convertPath(parse_url(urldecode($_SERVER['REQUEST_URI']), PHP_URL_PATH));
    //     $query = $_SERVER['QUERY_STRING'];
    //     $paths = ($path === '') ? array() : explode('/', $path);
    //     $referer = $this->____getReferer();
    //     $clientIp = $this->____getClientIp();

    //     $this->_method = $method;
    //     $this->_scheme = $scheme;
    //     $this->_host = $host;
    //     $this->_path = $path;
    //     $this->_query = $query;
    //     $this->_paths = $paths;
    //     $this->_referer = $referer;
    //     $this->_clientIp = $clientIp;
    //   } catch (\ValueError $th) {
    //     throw new \FFP\Errors\Http\MethodNotAllowed(array('message' => "Unsupported HTTP method. - {$_SERVER['REQUEST_METHOD']}"), \FFP\Enums\Http\Error::VIEW);
    //   } catch (\Throwable $th) { throw $th; }

    //   \FFP\Logger::info("requestHandle - {$_SERVER['REQUEST_METHOD']} {$scheme}://{$host}{$_SERVER['REQUEST_URI']}");
    // }

    // private function ____getScheme(): string { return $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? $_SERVER['REQUEST_SCHEME']; }

    // private function ____getReferer(): ?string {
    //   $referer = $_SERVER['HTTP_REFERER'] ?? null;

    //   if (isset($referer)) {
    //     $host = parse_url($referer, PHP_URL_HOST);
    //     $port = parse_url($referer, PHP_URL_PORT);
    //     $path = $this->____convertPath(parse_url($referer, PHP_URL_PATH));

    //     if (isset($port)) {
    //       $port = ":{$port}";
    //     } else { $port = ''; }

    //     if ($path !== '') { $path = "/{$path}"; }

    //     $referer = "{$host}{$port}{$path}";
    //   }

    //   return $referer;
    // }

    // private function ____getClientIp() { return $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR']; }
  }
?>