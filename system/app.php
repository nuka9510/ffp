<?php
  namespace FFP;

  /**
   * @property-read bool $isCli
   * @property-read bool $isWorker
   * @property-read array $argv
   * @property-read ?\Twig\Environment $twig
   * @property-read ?string $profile
   * @property-read string $charset
   * @property-read bool $xss
   * @property-read array<string,mixed> $env
   * @property-read ?\Psr\Http\Message\ServerRequestInterface $request
   * @property-read bool $isBoot
   */
  class App {
    private bool $_isCli;

    private bool $_isWorker;

    private array $_argv;

    private ?\Twig\Environment $_twig;

    /**
     * @var array<string,\FFP\Interfaces\Database\Driver>
     */
    private array $_DBDrivers;

    private ?string $_profile;

    private string $_charset;

    private bool $_xss;

    /**
     * @var array<string,mixed>
     */
    private array $_env;

    private ?\Psr\Http\Message\ServerRequestInterface $_request;

    /**
     * @var array{
     *   'body': \Laminas\HttpHandlerRunner\Emitter\SapiEmitter,
     *   'stream': \Laminas\HttpHandlerRunner\Emitter\SapiStreamEmitter
     * }
     */
    private array $_emmiter;

    private \ReflectionFunction $_handleNotFound;

    private \ReflectionFunction $_handleMethodNotAllowed;

    private \ReflectionFunction $_handleConditionNotMet;

    private bool $_isBoot = false;

    public function __get(string $name) {
      return match ($name) {
        'isCli' => $this->_isCli,
        'isWorker' => $this->_isWorker,
        'argv' => $this->_argv,
        'twig' => $this->_twig,
        'profile' => $this->_profile,
        'charset' => $this->_charset,
        'xss' => $this->_xss,
        'env' => $this->_env,
        'request' => $this->_request,
        'isBoot' => $this->_isBoot,
        default => null,
      };
    }

    public function __construct(bool $isCli, bool $isWorker, array $argv) {
      $this->_isCli = $isCli;
      $this->_isWorker = $isWorker;
      $this->_argv = $argv;
    }

    public function boot() {
      if (!$this->_isCli) { Logger::info('project boot - '.($_SERVER['APP_SCHEME'] ?? 'http://').($_SERVER['APP_HOST'] ?? 'localhost').':'.($_SERVER['APP_PORT'] ?? 8081)); }

      $this->_DBDrivers = \FFP\Database\Driver::getDrivers();
      $this->_profile = $_SERVER['APP_PROFILE'] ?? null;
      $this->_charset = $_SERVER['APP_CHARSET'] ?? 'UTF-8';
      $this->_xss = ($_SERVER['APP_XSS'] ?? 'off') === 'on';
      $this->_env = $GLOBALS['env'] ?? array();
      $this->_request = null;
      $this->_emmiter = array(
        'body' => new \Laminas\HttpHandlerRunner\Emitter\SapiEmitter(),
        'stream' => new \Laminas\HttpHandlerRunner\Emitter\SapiStreamEmitter()
      );

      if (!isset($this->_handleNotFound)) {
        $this->setHandleNotFound(function (App $app) { throw new \FFP\Errors\Response\NotFound('Route not found. path: /'.ltrim($app->_request->getUri()->getPath(), '/')); });
      }

      if (!isset($this->_handleMethodNotAllowed)) {
        $this->setHandleMethodNotAllowed(function (App $app) { throw new \FFP\Errors\Response\MethodNotAllowed('Method not Allowed. method: '.$app->_request->getMethod().' path: /'.ltrim($app->_request->getUri()->getPath(), '/')); });
      }

      if (!isset($this->_handleConditionNotMet)) {
        $this->setHandleConditionNotMet(function (App $app) { throw new \FFP\Errors\Response\NotFound('Condition not Met. uri: '.$app->_request->getUri()->__toString()); });
      }

      $this->_isBoot = true;

      $this->__initTwig();
    }

    public function requestHandle() {
      if ($this->_isCli) {
        $this->____cliHandle();
      } else { $this->____httpHandle(); }
    }

    public function shutdown() { Logger::info('project shutdown'); }

    public function getDBDriver(string $key = 'default'): ?\FFP\Interfaces\Database\Driver { return $this->_DBDrivers[$key]; }

    public function setHandleNotFound(callable $handle) { $this->_handleNotFound = new \ReflectionFunction($handle); }

    public function setHandleMethodNotAllowed(callable $handle) { $this->_handleMethodNotAllowed = new \ReflectionFunction($handle); }

    public function setHandleConditionNotMet(callable $handle) { $this->_handleConditionNotMet = new \ReflectionFunction($handle); }

    private function __initTwig() {
      if (!$this->_isCli) {
        $this->_twig = new \Twig\Environment(
          new \Twig\Loader\FilesystemLoader(__DIR__.'/../views'),
          array_merge(
            array('charset' => $this->_charset),
            $this->_env['template'] ?? array()
          )
        );

        $this->_twig->addFunction(
          new \Twig\TwigFunction(
            'server',
            function (string $name, mixed $default = null): mixed {
              $params = $this->_request->getServerParams();

              return $params[$name] ?? $default;
            }
          )
        );

        $this->_twig->addFunction(
          new \Twig\TwigFunction(
            'session',
            function (string $name, mixed $default = null): mixed { return $_SESSION[$name] ?? $default; }
          )
        );

        $this->_twig->addFunction(
          new \Twig\TwigFunction(
            'header',
            function (string $name): string { return $this->_request->getHeaderLine($name); }
          )
        );

        $this->_twig->addFunction(
          new \Twig\TwigFunction(
            'cookie',
            function (string $name, ?string $default = null): ?string {
              $params = $this->_request->getCookieParams();

              return $params[$name] ?? $default;
            }
          )
        );

        $this->_twig->addFunction(
          new \Twig\TwigFunction(
            'get',
            function (string $name, ?string $default = null): null|string|array {
              $params = $this->_request->getQueryParams();

              return $params[$name] ?? $default;
            }
          )
        );

        $this->_twig->addFunction(
          new \Twig\TwigFunction(
            'post',
            function (string $name, ?string $default = null): null|string|array {
              $params = $this->_request->getParsedBody();

              return $params[$name] ?? $default;
            }
          )
        );

        $this->_twig->addExtension(new \Twig\Extension\DebugExtension());
      } else { $this->_twig = null; }
    }

    private function ____cliHandle() {
      try {
        $this->____sessionStart();
        $this->____DBDriverRefresh();

        $uri = new \Laminas\Diactoros\Uri('/'.ltrim($_SERVER['argv'][1] ?? '/', '/'));
        $query = array();

        if ($uri->getQuery() !== '') { parse_str($uri->getQuery(), $query); }

        $request = new \Laminas\Diactoros\ServerRequest($_SERVER, array(), $uri, 'GET', 'php://input', array(), array(), $query);

        Logger::info("CLI {$request->getUri()}", $this->_argv);

        $match = Route\Cli\ROUTER->match($request);

        $this->_request = $request;

        match ($match->getStatus()) {
          \League\Route\MatchStatus::Found => Route\Cli\ROUTER->dispatch($this->_request),
          \League\Route\MatchStatus::NotFound => $this->_handleNotFound->invoke($this),
          \League\Route\MatchStatus::MethodNotAllowed => $this->_handleMethodNotAllowed->invoke($this),
          \League\Route\MatchStatus::ConditionNotMet => $this->_handleConditionNotMet->invoke($this),
        };
      } catch (\Throwable $th) {
        Logger::error(strval($th));
      } finally {
        $this->____DBDriverReset();

        $this->_request = null;

        session_write_close();
      }
    }

    private function ____httpHandle() {
      try {
        $this->____sessionStart();
        $this->____DBDriverRefresh();

        $request = \Laminas\Diactoros\ServerRequestFactory::fromGlobals($_SERVER, $_GET, $_POST, $_COOKIE, $_FILES);
        $response = null;

        Logger::info("{$request->getMethod()} {$request->getUri()}");

        $match = Route\Http\ROUTER->match($request);

        $this->_request = $request;

        $response = match ($match->getStatus()) {
          \League\Route\MatchStatus::Found => Route\Http\ROUTER->dispatch($this->_request),
          \League\Route\MatchStatus::NotFound => $this->_handleNotFound->invoke($this),
          \League\Route\MatchStatus::MethodNotAllowed => $this->_handleMethodNotAllowed->invoke($this),
          \League\Route\MatchStatus::ConditionNotMet => $this->_handleConditionNotMet->invoke($this),
        };
      } catch (\Throwable $th) {
        Logger::error(strval($th));

        if ($th instanceof \FFP\Interfaces\Response\Error) {
          $response = new \Laminas\Diactoros\Response\TextResponse(
            $th->getMessage(),
            ($th->status ?? \FFP\Enums\Response\Status::INTERNAL_SERVER_ERROR)->value,
            $this->env['headers'] ?? array()
          );
        } else if ($th instanceof \Twig\Error\LoaderError) {
          $response = new \Laminas\Diactoros\Response\TextResponse(
            '',
            \FFP\Enums\Response\Status::NOT_FOUND->value,
            $this->env['headers'] ?? array()
          );
        } else {
          $response = new \Laminas\Diactoros\Response\TextResponse(
            '',
            \FFP\Enums\Response\Status::INTERNAL_SERVER_ERROR->value,
            $this->env['headers'] ?? array()
          );
        }
      } finally {
        $this->____DBDriverReset();

        $this->_request = null;

        session_write_close();

        if (isset($response)) {
          try {
            $body = $response->getBody();

            if (
              $response->hasHeader('Content-Range') ||
              $response->hasHeader('Content-Disposition') ||
              $body->getMetadata('wrapper_type') === 'plainfile' ||
              ($body->getSize() ?? 0) > 1048576
            ) {
              $this->_emmiter['stream']->emit($response);
            } else { $this->_emmiter['body']->emit($response); }
          } catch (\Throwable $th) { Logger::error(strval($th)); }
        }
      }
    }

    private function ____sessionStart() {
      if (session_status() === PHP_SESSION_NONE) {
        $options = $this->_env['session'];

        if (
          $this->_isCli ||
          $this->_isWorker
        ) { $options['gc_probability'] = 0; }

        if (
          $options['save_handler'] === 'files' &&
          !is_dir($options['save_path'])
        ) { mkdir($options['save_path']); }

        session_start($options);
      }
    }

    private function ____DBDriverRefresh(): void {
      foreach ($this->_DBDrivers as $dk => $d) {
        if (!$d->isConnected()) { $d->connect(); }
      }
    }

    private function ____DBDriverReset(): void {
      foreach ($this->_DBDrivers as $dk => $d) { $d->reset(); }
    }
  }
?>