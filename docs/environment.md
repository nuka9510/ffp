# 환경 설정 가이드

FFP 프레임워크의 환경 변수(`.env`), 프로필별 애플리케이션 설정(`config/`), 데이터베이스 설정(`databases/`), Docker 크론 설정 방법입니다.

---

## 1. 환경 변수 (`.env`)
실행 시 `--env=.env.dev` 또는 `--env=.env.prod`로 지정한 환경 변수 파일을 로드합니다(미지정 시 `.env`).

| 변수명 | 설명 | 예시 |
| :--- | :--- | :--- |
| `APP_PROFILE` | 로드할 `config/` 및 `databases/` 프로필명 (미지정 시 `index`) | `dev`, `prod` |
| `APP_TIMEZONE` | 서버 타임존 설정 | `Asia/Seoul`, `UTC` |
| `APP_CHARSET` | 애플리케이션 기본 문자셋 (응답 헤더 및 Twig charset 적용) | `UTF-8` |
| `APP_XSS` | `Controller::getParam()` 전역 XSS 이스케이프 기본값 | `on`, `off` |
| `APP_WORKER_NUM` | FrankenPHP 워커 프로세스 수 | `1`, `4` |
| `APP_WATCH` | 소스 변경 감지 및 워커 자동 재시작 활성화 (`dev`용) | `watch` |
| `APP_SCHEME` | 서버 접속 프로토콜 스킴 | `http://`, `https://` |
| `APP_HOST` | 서버 접속 호스트 주소 | `localhost`, `example.com` |
| `APP_PORT` | 서버 리스닝 포트 | `8081` |
| `APP_LOG_LEVEL` | 애플리케이션 로그 레벨 | `DEBUG`, `INFO`, `ERROR` |
| `APP_DEBUG` | Caddy/FrankenPHP 디버그 모드 활성화 | `debug` |
| `APP_SERVER_LOG` | FrankenPHP 서버 로그 경로 | `./logs/frankenphp-server.log` |
| `APP_FRANKENPHP_LOG` | PHP 및 애플리케이션 로그 경로 | `./logs/frankenphp-application.log` |

---

## 2. 애플리케이션 설정 (`config/`)
`APP_PROFILE` 값에 따라 `config/{profile}.php`가 로드됩니다(`APP_PROFILE`이 비어 있으면 `config/index.php`).

- `config/index.php`: 기본 프로필
- `config/dev.php`: 개발 프로필 (`template.debug => true`, `template.cache => false`)
- `config/prod.php`: 운영 프로필 (`template.debug => false`, `template.cache => "{$_SERVER['DOCUMENT_ROOT']}/cache/twig"`)

### 선택 PHP 확장
- **redis** / **memcached**: 세션 `save_handler`를 해당 서비스로 설정할 경우 필요합니다.

```php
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
```

### Twig 템플릿 캐시 및 워커 모드 주의사항
- `App::boot()`에서 `'charset' => $this->_charset`와 `$this->_env['template']`을 병합해 `Twig\Environment`를 생성합니다.
- **개발 환경 (`dev`)**: `APP_WATCH=watch`가 활성화되어 있어 `.twig` 수정 시 워커가 재시작됩니다. 프로젝트 루트 내부에 캐시를 켜면 컴파일된 `.php` 캐시 파일이 `watch`를 다시 트리거할 수 있으므로 `cache => false` 유지를 권장합니다.
- **운영 환경 (`prod`)**: `auto_reload => null`은 `debug: false`를 따라 `false`로 동작합니다. `.dockerignore`에 `cache/*`가 포함되어 있어 이미지 재빌드 및 컨테이너 재생성 시 캐시가 자동 초기화되며, 볼륨 마운트나 컨테이너 단순 재시작 시에는 `/app/cache/twig` 삭제 후 워커를 재시작해야 변경된 템플릿이 반영됩니다.

---

## 3. 데이터베이스 프로필 설정 (`databases/`)
`APP_PROFILE` 값에 따라 `databases/{profile}.php`(미지정 시 `databases/index.php`)가 로드됩니다.

```php
<?php
  \FFP\Database\Driver::set(
    'default',
    array(
      'dsn' => 'mysql:host=localhost;dbname=test;charset=utf8mb4',
      'username' => 'db_user',
      'password' => 'db_password',
      'options' => array(
        \PDO::ATTR_EMULATE_PREPARES => false
      )
    )
  );
?>
```

---

## 4. 세션 GC 크론 (`docker-cron-job`)
워커 모드 및 CLI 실행 시에는 `gc_probability`가 `0`으로 비활성화되므로, Docker 환경에서는 `docker-cron-job`을 통해 내장 CLI 라우트 `/__session_gc`를 주기적으로 실행하여 만료 세션을 정리합니다.

```cron
00 00 * * * root touch /app/logs/cron.log && /app/run-cli.sh /__session_gc --env=.env.prod >> /app/logs/cron.log 2>&1
```
