<?php
  namespace FFP;

  require_once(__DIR__.'/../vendor/autoload.php');
  require_once(__DIR__.'/logger.php');

  $_SERVER['DOCUMENT_ROOT'] = realpath(__DIR__.'/../');

  $__is_cli = (PHP_SAPI === 'cli');
  $__is_worker = boolval($_SERVER['FRANKENPHP_WORKER'] ?? null);
  $__argv = array();

  if ($__is_cli) {
    foreach ($_SERVER['argv'] ?? array() as $vi => $v) {
      if ($vi <= 1) { continue; }

      if (preg_match('/^--(?P<key>[^=]+)=(?P<value>.*)$/', $v, $matches)) {
        $__argv[$matches['key']] = ($matches['value'] !== '') ? $matches['value'] : null;
      } else if (preg_match('/^--(?P<key>[^=]+)$/', $v, $matches)) {
        $__argv[$matches['key']] = true;
      }
    }

    $__dotenv = \Dotenv\Dotenv::createImmutable($_SERVER['DOCUMENT_ROOT'], is_string($__argv['env'] ?? null) ? $__argv['env'] : null);
    $__dotenv->load();

    unset($__dotenv);
  }

  $__flag = true;

  try {
    require_once(__DIR__.'/require.php');
    require_once(__DIR__.'/app.php');

    $__profile = $_SERVER['APP_PROFILE'] ?? '';

    if ($__profile === '') { $__profile = null; }

    $__config = __DIR__.'/../config/'.($__profile ?? 'index').'.php';
    
    if (file_exists($__config)) {
      require_once($__config);
    } else { throw new \Exception('Configuration file not found for profile: '.($__profile ?? '')); }

    $__database = __DIR__.'/../databases/'.($__profile ?? 'index').'.php';
    
    if (file_exists($__database)) {
      require_once($__database);
    } else { throw new \Exception('Database configuration file not found for profile: '.($__profile ?? '')); }

    unset($__profile);
    unset($__config);
    unset($__database);
  } catch (\Throwable $th) {
    \FFP\Logger::error($th->getMessage());

    $__flag = false;
  }

  if ($__flag) {
    $app = new \FFP\App($__is_cli, $__is_worker, $__argv);

    $__strategy = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(__DIR__.'/strategy'));
    $__route = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(__DIR__.'/route'));

    foreach ($__strategy as $si => $s) {
      if (
        $s->isFile() &&
        $s->getExtension() === 'php'
      ) { require_once($s->getPathname()); }
    }

    foreach ($__route as $ri => $r) {
      if (
        $r->isFile() &&
        $r->getExtension() === 'php'
      ) { require_once($r->getPathname()); }
    }

    if ($__is_cli) {
      require_once(__DIR__.'/../routes/cli.php');
    } else { require_once(__DIR__.'/../routes/http.php'); }

    unset($__strategy);
    unset($__route);
    unset($__is_cli);
    unset($__is_worker);
    unset($__argv);

    try {
      require_once(__DIR__.'/../index.php');
    } catch (\Throwable $th) {
      \FFP\Logger::error($th->getMessage());

      $__flag = false;
    }

    if ($app->isBoot) {
      if ($__flag) {
        unset($__flag);

        if ($app->isWorker) {
          while (frankenphp_handle_request([$app, 'requestHandle'])) { gc_collect_cycles(); }
        } else { $app->requestHandle(); }
      }
    }

    $app->shutdown();
  }
?>