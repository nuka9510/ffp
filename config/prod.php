<?php
  $env = array(
    'headers' => array('Cache-Control' => 'no-cache, no-store, must-revalidate'),
    'session' => array(
      'name' => 'PHPSESSID',
      'save_handler' => 'files',
      'save_path' => "{$_SERVER['DOCUMENT_ROOT']}/sessions",
      'use_strict_mode' => true,
      'use_cookies' => true,
      'use_only_cookies' => true,
      'cookie_lifetime' => 0,
      'cookie_secure' => false,
      'cookie_httponly' => true,
      'cookie_samesite' => 'Lax',
      'gc_maxlifetime' => 1440,
      'gc_probability' => 1,
      'gc_divisor' => 100
    ),
    'template' => array(
      'debug' => false,
      'cache' => "{$_SERVER['DOCUMENT_ROOT']}/cache/twig",
      'auto_reload' => null,
      'strict_variables' => false,
      'autoescape' => 'html',
      'optimizations' => -1,
      'use_yield' => false,
    )
  );
?>