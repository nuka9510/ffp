<?php
  namespace FFP\Implements\Route;

  /**
   * @property-read \FFP\App $context
   * @property-read array<string,string|string[]> $headers
   * @property-read ?\FFP\Interfaces\Response\Error $error
   */
  abstract class Response implements \FFP\Interfaces\Route\Response {
    private \FFP\App $_app;

    /**
     * @var array<string,string|string[]>
     */
    private array $_headers;

    private ?\FFP\Interfaces\Response\Error $_error;

    public function __get(string $name) {
      return match ($name) {
        'context' => $this->_app,
        'headers' => $this->_headers,
        'error' => $this->_error,
        default => null,
      };
    }

    public function __isset($name) {
      return match ($name) {
        'context' => isset($this->_app),
        'headers' => isset($this->_headers),
        'error' => isset($this->_error),
        default => false,
      };
    }

    public function __construct(\FFP\App $app) {
      $this->_app = $app;

      $this->_headers = $app->env['headers'] ?? array();
      $this->_error = null;
    }

    public function setHeader(string $name, string $value, bool $replace = true): void {
      $header = $this->_headers[$name] ?? null;

      if (
        !$replace &&
        isset($header)
      ) {
        if (!is_array($header)) { $this->_headers[$name] = array($header); }

        array_push($this->_headers[$name], $value);
      } else { $this->_headers[$name] = $value; }
    }

    public function setError(\FFP\Interfaces\Response\Error $error): void { $this->_error = $error; }

    public function redirect(string $path, \FFP\Enums\Response\Status $status = \FFP\Enums\Response\Status::SEE_OTHER): \Psr\Http\Message\ResponseInterface { return new \Laminas\Diactoros\Response(); }

    public function goBack(?string $msg, \FFP\Enums\Response\Status $status = \FFP\Enums\Response\Status::FORBIDDEN): \Psr\Http\Message\ResponseInterface { return new \Laminas\Diactoros\Response(); }

    public function view(string $path, array $res = array(), bool $return = false): string|\Psr\Http\Message\ResponseInterface { return new \Laminas\Diactoros\Response(); }

    public function text(string $msg): \Psr\Http\Message\ResponseInterface { return new \Laminas\Diactoros\Response(); }

    public function json(array $res = array()): \Psr\Http\Message\ResponseInterface { return new \Laminas\Diactoros\Response(); }

    public function file(string $path, bool $attach = false, ?string $fileName = null): \Psr\Http\Message\ResponseInterface { return new \Laminas\Diactoros\Response(); }
  }
?>