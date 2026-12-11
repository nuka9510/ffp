# FFP 종합 개발 가이드

이 문서는 FFP (FrankenPHP Framework Project)의 라우팅, 미들웨어, MVC, Twig 템플릿 및 에러 처리 방법을 설명합니다. 환경 설정은 [환경 설정 가이드](environment.md)를 참조하세요.

---

## 1. 라우팅 및 미들웨어 (League Route)

FFP는 **League Route** (`league/route`)와 **League Container** (`league/container`), **PSR-7** (`laminas/laminas-diactoros`)을 기반으로 HTTP와 CLI 라우팅을 처리합니다.

### 1.1 HTTP 라우팅 (`routes/http.php`)

`FFP\Route\Http\ROUTER` 상수를 통해 라우트를 등록합니다. 기본 전략은 `FFP\Route\Http\WEB_STRATEGY`이며, JSON API 라우트나 그룹에는 `FFP\Route\Http\API_STRATEGY`를 지정할 수 있습니다.

```php
<?php
  use \FFP\Route\Http;

  // 기본 Web 라우팅 (WEB_STRATEGY)
  Http\ROUTER->get('/', [\Controllers\Index::class, 'getIndex']);
  Http\ROUTER->get('/{id:number}', [\Controllers\Index::class, 'getIndex']);

  // API 그룹 라우팅 (API_STRATEGY)
  Http\ROUTER->group('/api', function (\League\Route\RouteGroup $group) {
    $group->get('/users/{id:number}', [\Controllers\User::class, 'getUser']);
    $group->post('/users', [\Controllers\User::class, 'createUser']);
  })->setStrategy(Http\API_STRATEGY);
?>
```

#### 라우트 파라미터 자동 바인딩
`FFP\Strategies\WebStrategy`, `ApiStrategy`, `CliStrategy`는 `FFP\Traits\Strategy` 트레이트를 통해 리플렉션 기반 파라미터 자동 주입을 지원합니다.
- 라우트 변수(`{id:number}` 등)는 파라미터 이름과 매칭되어 `\FFP\Enums\Val\Type` 기준으로 `int`, `float`, `bool`, `string` 타입으로 변환됩니다(변환 실패 시 기본값 폴백, nullable이면 `null`, 필수 non-nullable이면 `InvalidArgumentException` 발생).
- `\Psr\Http\Message\ServerRequestInterface` 타입 파라미터가 선언되어 있으면 현재 PSR-7 요청 객체가 주입됩니다.
- 컨트롤러 클래스는 `CONTAINER`를 통해 `\FFP\App` 인스턴스가 자동 주입됩니다.

### 1.2 PSR-15 미들웨어
개별 라우트, 라우트 그룹 또는 라우터 전역에 PSR-15 `MiddlewareInterface`를 연결할 수 있습니다.

```php
<?php
  use \FFP\Route\Http;

  // 전역 미들웨어
  Http\ROUTER->middleware(new \Middlewares\AuthMiddleware());

  // 특정 라우트 또는 그룹 미들웨어
  Http\ROUTER->get('/admin', [\Controllers\Admin::class, 'index'])
    ->middleware(new \Middlewares\AdminMiddleware());
?>
```

### 1.3 CLI 라우팅 (`routes/cli.php`)

`FFP\Route\Cli\ROUTER` 상수에 `get()`으로 CLI 경로를 등록합니다. 기본 전략은 `FFP\Route\Cli\CLI_STRATEGY`입니다.

```php
<?php
  use \FFP\Route\Cli;

  Cli\ROUTER->get('/', function () {
    \FFP\Logger::debug('cli route index');
  });

  Cli\ROUTER->get('/batch/{id:number}', [\Controllers\Batch::class, 'run']);
?>
```

- CLI 실행 시 `./run-cli.sh /batch/10?mode=fast --env=.env.dev --dry-run`처럼 URI 쿼리 스트링, `--key=value`, `--flag`(`true`), `--key=`(`null`) 형식으로 인자를 전달할 수 있으며, 컨트롤러의 `$this->getParam()`으로 동일하게 조회할 수 있습니다.
- 내장 시스템 CLI 라우트로 `/__session_gc`가 기본 등록되어 있습니다([system/route/cli.php](../system/route/cli.php)).

### 1.4 라우트 매칭 실패 핸들러 커스터마이징 (`index.php`)
`$app->boot()` 호출 전에 `NotFound`, `MethodNotAllowed`, `ConditionNotMet` 기본 핸들러를 재정의할 수 있습니다.

```php
<?php
  $app->setHandleNotFound(function (\FFP\App $app) {
    $response = new \FFP\DTO\Http\Response($app);

    return $response->view('errors/404');
  });

  $app->boot();
?>
```

---

## 2. MVC 패턴

### 2.1 Controller (`controllers/`)
`\FFP\Core\Controller`를 상속하며, HTTP 핸들러는 `\Psr\Http\Message\ResponseInterface`를 반환합니다(`API_STRATEGY`에서는 배열 또는 `JsonSerializable`을 직접 반환해도 자동으로 JSON 응답으로 변환됩니다).

```php
<?php
  namespace Controllers;

  use \FFP\Enums\Val\Type;

  class Index extends \FFP\Core\Controller {
    public function getIndex(int $id = 0): \Psr\Http\Message\ResponseInterface {
      $keyword = $this->getParam('q', Type::STRING, '');
      $model = $this->getModel(\Models\Index::class);
      $user = $model->getUser($id);

      return $this->response->view('index', array(
        'id' => $id,
        'keyword' => $keyword,
        'user' => $user,
      ));
    }
  }
?>
```

- **`$this->getParam($key, $type, $default, $xss)`**: 요청 파라미터 조회·타입 변환·XSS 이스케이프 처리
  - HTTP: `GET`(Query), `POST`(JSON 또는 Form ParsedBody), `PUT`/`PATCH`/`DELETE`/`HEAD`/`OPTIONS`(JSON 또는 `application/x-www-form-urlencoded`)
  - CLI: URI Query + CLI `--key=value` / `--flag` (`$this->context->argv`)
- **`$this->getFile($key)`**: PSR-7 `\Psr\Http\Message\UploadedFileInterface` (또는 배열) 반환
- **`$this->response`**: `view()`, `json()`, `text()`, `file()`, `redirect()`, `goBack()`, `setHeader()`, `setError()` 제공
  - 파일 응답이나 1MB 초과 본문, `Content-Range`/`Content-Disposition` 헤더 포함 응답은 자동으로 `SapiStreamEmitter`로 스트리밍 출력됩니다.

### 2.2 Model (`models/`)
`\FFP\Core\Model`을 상속받으며, 주입된 DB 드라이버의 쿼리/트랜잭션 메서드를 직접 호출합니다.

```php
<?php
  namespace Models;

  use \FFP\Enums\Database\Operator;

  class Index extends \FFP\Core\Model {
    public function getUser(int $id): mixed {
      $this->query('SELECT * FROM users');
      $this->where(Operator::AND, 'id = ?', array($id));
      $this->select();

      return $this->fetch();
    }
  }
?>
```

### 2.3 View (`views/`, Twig)
FFP는 **Twig 3** (`twig/twig`)를 기본 템플릿 엔진으로 사용합니다. `$this->response->view('index', $data)` 호출 시 `views/index.twig`를 렌더링합니다.

```twig
{# views/index.twig #}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>FFP</title>
</head>
<body>
  Frankenphp Framework Project - {{ id }}
</body>
<script src="/assets/js/index.js"></script>
</html>
```

- Twig는 기본적으로 HTML 자동 이스케이프(`autoescape: 'html'`)가 활성화되어 있습니다.
- `DebugExtension`이 기본 등록되어 있어 `debug: true`(`dev` 프로필) 환경에서 `{{ dump(변수) }}` 또는 `{{ dump() }}`를 사용할 수 있으며, `prod`(`debug: false`)에서는 출력되지 않습니다.
- 존재하지 않는 템플릿 요청(`\Twig\Error\LoaderError`)은 HTTP `404 Not Found`로 처리됩니다.

#### Twig 내장 함수 (HTTP 모드)
`App::boot()` 시 아래 헬퍼 함수들이 자동 등록되어 모든 `.twig` 템플릿에서 바로 사용할 수 있습니다.

| 함수 | 설명 | 예시 |
| :--- | :--- | :--- |
| `server(name, default)` | `ServerParams` 조회 | `{{ server('HTTP_HOST') }}` |
| `session(name, default)` | `$_SESSION` 조회 | `{{ session('user_name', 'Guest') }}` |
| `header(name)` | 요청 헤더 문자열 조회 | `{{ header('User-Agent') }}` |
| `cookie(name, default)` | 요청 쿠키 조회 | `{{ cookie('theme', 'light') }}` |
| `get(name, default)` | Query 파라미터 조회 | `{{ get('q', '') }}` |
| `post(name, default)` | Parsed Body 조회 | `{{ post('email', '') }}` |

*(추가 전역 변수나 커스텀 함수는 `index.php`에서 `$app->boot()` 직후 `$app->twig->addGlobal()` / `addFunction()`으로 등록할 수 있습니다.)*

---

## 3. 에러 처리

### 예외 던지기 (`\FFP\Errors\Response\*`)
컨트롤러나 미들웨어에서 `\FFP\Interfaces\Response\Error` 구현 예외를 던지면 전략에 따라 일관되게 처리됩니다.

- `NotFound` (404), `Unauthorized` (401), `Forbidden` (403), `MethodNotAllowed` (405), `InternalServerError` (500)
- 또는 컨트롤러에서 `$this->response->setError(new \FFP\Errors\Response\Forbidden('접근 권한이 없습니다.'));` 설정 후 응답 메서드를 호출하면 에러 응답이 반환됩니다.

---

## 4. 상세 가이드 모음
- **[환경 설정 가이드](environment.md)**
- **[Database CRUD 가이드](database_crud.md)**
- **[Database 드라이버 지원 현황](database_drivers.md)**
- **[API 레퍼런스](api_reference.md)**
- **[유틸리티 가이드](utils.md)**
