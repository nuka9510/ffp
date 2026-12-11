<?php
  namespace FFP\Core;

  /**
   * @property-read \FFP\App $context
   * @property-read \FFP\Interfaces\Route\Request $request
   * @property-read \FFP\Interfaces\Route\Response $response
   */
  class Controller {
    private \FFP\App $_context;

    private \FFP\Interfaces\Route\Request $_request;

    private \FFP\Interfaces\Route\Response $_response;

    private array $_params;

    /**
     * @var array<string,\Psr\Http\Message\UploadedFileInterface|\Psr\Http\Message\UploadedFileInterface[]>
     */
    private array $_files;

    public function __get(string $name) {
      return match ($name) {
        'context' => $this->_context,
        'request' => $this->_request,
        'response' => $this->_response,
        default => null,
      };
    }

    public function __construct(\FFP\App $app) {
      $this->_context = $app;
      $this->_request = $app->isCli
        ? new \FFP\DTO\Cli\Request($app)
        : new \FFP\DTO\Http\Request($app);
      $this->_response = $app->isCli
        ? new \FFP\DTO\Cli\Response($app)
        : new \FFP\DTO\Http\Response($app);
      $this->_params = $this->_request->getParams();
      $this->_files = $this->_request->getUploadedFiles();
    }

    protected function xssEscape(string $arg): string { return htmlspecialchars($arg, ENT_QUOTES | ENT_HTML5); }

    protected function xssUnescape(string $arg): string { return htmlspecialchars_decode($arg, ENT_QUOTES | ENT_HTML5); }

    protected function getParam(string $key, ?\FFP\Enums\Val\Type $type = null, mixed $default = null, ?bool $xss = null): mixed {
      $param = $this->_params[$key] ?? null;

      if (is_array($param)) {
        $this->____getParamArr($param, $type, $default, $xss);
      } else { $this->____convertParam($param, $type, $default, $xss); }

      return $param;
    }

    /**
     * @return null|\Psr\Http\Message\UploadedFileInterface|\Psr\Http\Message\UploadedFileInterface[]
     */
    protected function getFile(string $key): null|array|\Psr\Http\Message\UploadedFileInterface { return $this->_files[$key] ?? null; }

    /**
     * @template T of \FFP\Core\Model
     *
     * @param  class-string<T> $model
     * @return T
     */
    protected function getModel(string $model, string $driver = 'default'): \FFP\Core\Model {
      $_driver = $this->_context->getDBDriver($driver);

      if (isset($_driver)) {
        return new $model($_driver);
      } else { throw new \FFP\Errors\Controller('Driver not found.'); }
    }

    private function ____getParamArr(array &$param, ?\FFP\Enums\Val\Type $type, mixed $default, ?bool $xss): void {
      foreach ($param as &$v) {
        if (is_array($v)) {
          $this->____getParamArr($v, $type, $default, $xss);
        } else { $this->____convertParam($v, $type, $default, $xss); }
      }
    }

    private function ____convertParam(mixed &$param, ?\FFP\Enums\Val\Type $type, mixed $default, ?bool $xss): void {
      if (
        isset($param) &&
        isset($type)
      ) { $param = $type->setType($param); }

      if (
        isset($default) &&
        !isset($param)
      ) { $param = isset($type) ? $type->setType($default) : $default; }

      if (is_string($param)) {
        if (!is_bool($xss)) { $xss = $this->_context->xss; }

        if ($xss) { $param = $this->xssEscape($param); }
      }
    }
  }
?>