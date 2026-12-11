<?php
  namespace FFP\Interfaces\Route;

  /**
   * @property-read \FFP\App $context
   * @property-read array<string,string|string[]> $headers
   * @property-read ?\FFP\Interfaces\Response\Error $error
   */
  interface Response {
    public function __construct(\FFP\App $app);

    public function setHeader(string $name, string $value, bool $replace = true): void;

    public function setError(\FFP\Interfaces\Response\Error $error): void;

    public function redirect(string $path, \FFP\Enums\Response\Status $status = \FFP\Enums\Response\Status::SEE_OTHER): \Psr\Http\Message\ResponseInterface;

    public function goBack(?string $msg, \FFP\Enums\Response\Status $status = \FFP\Enums\Response\Status::FORBIDDEN): \Psr\Http\Message\ResponseInterface;

    public function view(string $path, array $res = array(), bool $return = false): string|\Psr\Http\Message\ResponseInterface;

    public function text(string $msg): \Psr\Http\Message\ResponseInterface;

    public function json(array $res = array()): \Psr\Http\Message\ResponseInterface;

    public function file(string $path, bool $attach = false, ?string $fileName = null): \Psr\Http\Message\ResponseInterface;
  }
?>