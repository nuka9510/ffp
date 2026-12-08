<?php
  namespace FFP\DTO\Http;

  /**
   * @property-read \FFP\App $context
   * @property-read array<string,bool>[] $headers
   */
  class Response extends \FFP\Implements\Route\Response {
    /**
     * @var array<string,bool>[]
     */
    private array $_headers = array();

    private string $_path;

    public function __get(string $name) {
      return match ($name) {
        'context' => parent::__get('context'),
        'headers' => $this->_headers,
        default => null,
      };
    }

    public function setHeader(string $header, bool $replace = true): void { array_push($this->_headers, array($header, $replace)); }

    public function redirect(string $path, \FFP\Enums\Response\Status $status = \FFP\Enums\Response\Status::SEE_OTHER): void {
      http_response_code($status->value);

      header("Location: {$path}");
    }

    public function goBack(?string $msg, \FFP\Enums\Response\Status $status = \FFP\Enums\Response\Status::FORBIDDEN): void {
      http_response_code($status->value);

      $this->____headerApp();
      $this->____headerRes();

      header("Content-Type: text/html; charset={$this->context->charset}");

      $html = '<script>';

      if ($msg !== null) { $html .= 'alert(\''.addslashes($msg).'\');'; }

      $html .= "
          history.back();
        </script>
      ";

      file_put_contents('php://output', $html);
    }

    public function view(string $path, array $res = array(), bool $return = false): string|\Psr\Http\Message\ResponseInterface {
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
        $response = new \Laminas\Diactoros\Response();

        http_response_code(\FFP\Enums\Response\Status::OK->value);

        $this->____headerApp();
        $this->____headerRes();

        header("Content-Type: text/html; charset={$this->context->charset}");

        $response->getBody()->write($view);

        return $response;
      } else { return $view; }
    }

    public function text(string $msg): void {
      http_response_code(\FFP\Enums\Response\Status::OK->value);

      $this->____headerApp();
      $this->____headerRes();

      header("Content-Type: text/plain; charset={$this->context->charset}");

      file_put_contents('php://output', $msg);
    }

    public function json(array $res = array()): void {
      http_response_code(\FFP\Enums\Response\Status::OK->value);

      $this->____headerApp();
      $this->____headerRes();

      header("Content-Type: application/json; charset={$this->context->charset}");

      file_put_contents('php://output', json_encode($res, JSON_UNESCAPED_UNICODE));
    }

    public function file(string $path, bool $attach = false, ?string $fileName = null): void {
      if (!isset($path)) {
        $this->error(new \FFP\Errors\Response\NotFound('File not found.'));

        return;
      }

      $this->____headerApp();
      $this->____headerRes();

      header("Content-Length: ".filesize($path).";");

      if ($attach) {
        $ext = array_slice(explode('.', $path), -1, 1)[0];

        header("Content-Disposition: attachment; filename*={$this->context->charset}''".rawurlencode(isset($fileName) ? $fileName : time()).".{$ext}");
        header("Content-Type: application/octet-stream;");
      } else { header("Content-Type: ".mime_content_type($path).";"); }

      readfile($path);
    }

    public function error(\FFP\Interfaces\Response\Error $error): void {
      // http_response_code($error->status->value);

      // if ($error::class === \FFP\Errors\Response\MethodNotAllowed::class) { header('Allow: '.implode(', ', array_map(function ($m) { return $m->value; }, \FFP\Enums\Response\Method::cases()))); }

      // match ($error->type) {
      //   \FFP\Enums\Response\Error::HTML => $this->____errorView($error),
      //   \FFP\Enums\Response\Error::TEXT => $this->____errorText($error),
      // };
    }

    private function ____headerApp() {
      foreach ($this->context->env['headers'] as $hi => $h) { header($h[0], $h[1] ?? true); }
    }

    private function ____headerRes() {
      foreach ($this->_headers as $hi => $h) { header($h[0], $h[1]); }
    }

    // private function ____errorView(\FFP\Interfaces\Http\Error $error) {
    //   $this->_path = "{$_SERVER['DOCUMENT_ROOT']}/views/errors/{$error->status->value}.php";

    //   if (!file_exists($this->_path)) {
    //     unset($this->_path);

    //     return $this->____errorText($error);
    //   }

    //   ob_start();

    //   $res = array('message' => $error->getMessage());

    //   extract($res, EXTR_SKIP);

    //   try {
    //     include($this->_path);

    //     unset($this->_path);
    //   } catch (\Throwable $th) { \FFP\Logger::error($th->getMessage()); }

    //   $view = ob_get_contents();

    //   ob_end_clean();

    //   $this->____headerApp();

    //   header("Content-Type: text/html; charset={$this->context->charset}");

    //   file_put_contents('php://output', $view);
    // }

    // private function ____errorText(\FFP\Interfaces\Http\Error $error) {
    //   $this->____headerApp();

    //   header("Content-Type: text/plain; charset={$this->context->charset}");

    //   file_put_contents('php://output', $error->getMessage());
    // }
  }
?>