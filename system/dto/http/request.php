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
  }
?>