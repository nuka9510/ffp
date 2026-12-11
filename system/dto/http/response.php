<?php
  namespace FFP\DTO\Http;

  /**
   * @property-read \FFP\App $context
   * @property-read array<string,string|string[]> $headers
   * @property-read ?\FFP\Interfaces\Response\Error $error
   */
  class Response extends \FFP\Implements\Route\Response {
    private string $_path;

    public function __get(string $name) {
      return match ($name) {
        'context' => parent::__get('context'),
        'headers' => parent::__get('headers'),
        'error' => parent::__get('error'),
        default => null,
      };
    }

    public function redirect(string $path, \FFP\Enums\Response\Status $status = \FFP\Enums\Response\Status::SEE_OTHER): \Psr\Http\Message\ResponseInterface { return isset($this->error) ? $this->__error() : $this->__redirect($path, $status); }

    public function goBack(?string $msg, \FFP\Enums\Response\Status $status = \FFP\Enums\Response\Status::FORBIDDEN): \Psr\Http\Message\ResponseInterface { return isset($this->error) ? $this->__error() : $this->__goBack($msg, $status); }

    public function view(string $path, array $res = array(), bool $return = false): string|\Psr\Http\Message\ResponseInterface { return isset($this->error) ? $this->__error() : $this->__view($path, $res, $return); }

    public function text(string $msg): \Psr\Http\Message\ResponseInterface { return isset($this->error) ? $this->__error() : $this->__text($msg); }

    public function json(array $res = array()): \Psr\Http\Message\ResponseInterface { return isset($this->error) ? $this->__error() : $this->__json($res); }

    public function file(string $path, bool $attach = false, ?string $fileName = null): \Psr\Http\Message\ResponseInterface {
      if (
        !is_file($path) ||
        !is_readable($path)
      ) { $this->setError(new \FFP\Errors\Response\NotFound('File not found.')); }

      return isset($this->error) ? $this->__error() : $this->__file($path, $attach, $fileName);
    }

    private function __error(): \Psr\Http\Message\ResponseInterface {
      \FFP\Logger::error(strval($this->error));

      return new \Laminas\Diactoros\Response\TextResponse(
        $this->error->getMessage(),
        ($this->error->status ?? \FFP\Enums\Response\Status::INTERNAL_SERVER_ERROR)->value,
        $this->headers
      );
    }

    private function __redirect(string $path, \FFP\Enums\Response\Status $status = \FFP\Enums\Response\Status::SEE_OTHER): \Psr\Http\Message\ResponseInterface {
      return new \Laminas\Diactoros\Response\RedirectResponse(
        new \Laminas\Diactoros\Uri($path),
        $status->value,
        $this->headers
      );
    }

    private function __goBack(?string $msg, \FFP\Enums\Response\Status $status = \FFP\Enums\Response\Status::FORBIDDEN): \Psr\Http\Message\ResponseInterface {
      $html = '<script>';

      if ($msg !== null) { $html .= 'alert(\''.addslashes($msg).'\');'; }

      $html .= "
          history.back();
        </script>
      ";

      $this->setHeader('Content-Type', "text/html; charset={$this->context->charset}");

      return new \Laminas\Diactoros\Response\HtmlResponse(
        $html,
        $status->value,
        $this->headers
      );
    }

    private function __view(string $path, array $res = array(), bool $return = false): string|\Psr\Http\Message\ResponseInterface {
      $this->_path = "{$_SERVER['DOCUMENT_ROOT']}/views/{$path}.php";

      unset($path);

      ob_start();

      extract($res, EXTR_SKIP);

      try {
        include($this->_path);

        unset($this->_path);
      } catch (\Throwable $th) { \FFP\Logger::error($th->getMessage()); }

      $view = ob_get_contents();

      ob_end_clean();

      if (!$return) {
        $this->setHeader('Content-Type', "text/html; charset={$this->context->charset}");

        return new \Laminas\Diactoros\Response\HtmlResponse(
          $view,
          \FFP\Enums\Response\Status::OK->value,
          $this->headers
        );
      } else { return $view; }
    }

    private function __text(string $msg): \Psr\Http\Message\ResponseInterface {
      $this->setHeader('Content-Type', "text/plain; charset={$this->context->charset}");

      return new \Laminas\Diactoros\Response\TextResponse(
        $msg,
        \FFP\Enums\Response\Status::OK->value,
        $this->headers
      );
    }

    private function __json(array $res = array()): \Psr\Http\Message\ResponseInterface {
      $this->setHeader('Content-Type', "application/json; charset={$this->context->charset}");

      return new \Laminas\Diactoros\Response\JsonResponse(
        $res,
        \FFP\Enums\Response\Status::OK->value,
        $this->headers,
        \Laminas\Diactoros\Response\JsonResponse::DEFAULT_JSON_FLAGS | JSON_UNESCAPED_UNICODE
      );
    }

    private function __file(string $path, bool $attach = false, ?string $fileName = null): \Psr\Http\Message\ResponseInterface {
      $this->setHeader('Content-Length', strval(filesize($path)));

      if ($attach) {
        $ext = pathinfo($path, PATHINFO_EXTENSION);
        $name = rawurlencode($fileName ?? strval(time())).(($ext !== '') ? ".{$ext}" : '');

        $this->setHeader('Content-Disposition', "attachment; filename*={$this->context->charset}''{$name}");
        $this->setHeader('Content-Type', 'application/octet-stream');
      } else { $this->setHeader('Content-Type', mime_content_type($path) ?: 'application/octet-stream'); }

      return new \Laminas\Diactoros\Response(
        new \Laminas\Diactoros\Stream($path, 'rb'),
        \FFP\Enums\Response\Status::OK->value,
        $this->headers
      );
    }
  }
?>