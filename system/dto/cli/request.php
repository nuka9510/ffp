<?php
  namespace FFP\DTO\Cli;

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
      $params = $this->request->getQueryParams();

      if (empty($params)) {
        $query = $this->request->getUri()->getQuery();

        if ($query !== '') { parse_str($query, $params); }
      }

      $argv = $this->context->argv;

      foreach ($argv as $k => $v) { $params[$k] = $v; }

      $this->__setParamsNull($params);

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