# API 레퍼런스

FFP 프레임워크의 주요 객체·인터페이스·Enum·예외 클래스 명세입니다.

---

## 1. `FFP\App`
애플리케이션의 핵심 커널 객체입니다.

### 프로퍼티 (Read-only)
- `isCli` (`bool`): 현재 실행 환경이 CLI인지 여부
- `isWorker` (`bool`): FrankenPHP 워커 모드 동작 여부
- `argv` (`array`): CLI 실행 시 파싱된 `--key=value` / `--flag` 옵션 배열 (HTTP 모드에서는 빈 배열)
- `profile` (`?string`): 현재 활성화된 프로필명 (`APP_PROFILE`)
- `charset` (`string`): 애플리케이션 기본 문자셋 (`APP_CHARSET`, 기본 `'UTF-8'`)
- `xss` (`bool`): 전역 XSS 필터링 기본 활성화 여부 (`APP_XSS === 'on'`)
- `env` (`array<string,mixed>`): `config/{profile}.php`에 정의된 `$env` 설정 배열
- `request` (`?\Psr\Http\Message\ServerRequestInterface`): 현재 처리 중인 PSR-7 요청 객체 (요청 종료 시 `null`로 초기화)
- `twig` (`?\Twig\Environment`): HTTP 모드에서 초기화된 Twig 템플릿 환경 객체 (`DebugExtension` 및 내장 함수 포함, CLI 모드에서는 `null`)
- `isBoot` (`bool`): `boot()` 실행 완료 여부

### 메서드
- `boot()`: DB 드라이버, 설정, Twig 환경(HTTP 모드: `DebugExtension` 및 내장 함수 `server`·`session`·`header`·`cookie`·`get`·`post` 포함), Emitter, 기본 라우트 에러 핸들러 초기화
- `setHandleNotFound(callable $handle)`: `MatchStatus::NotFound` 커스텀 핸들러 등록 (`fn(App $app)`)
- `setHandleMethodNotAllowed(callable $handle)`: `MatchStatus::MethodNotAllowed` 커스텀 핸들러 등록 (`fn(App $app)`)
- `setHandleConditionNotMet(callable $handle)`: `MatchStatus::ConditionNotMet` 커스텀 핸들러 등록 (`fn(App $app)`)

### Twig 내장 함수 (`FFP\App` 등록, HTTP 모드)
- `server(string $name, mixed $default = null): mixed`: 현재 요청의 `ServerParams` 조회
- `session(string $name, mixed $default = null): mixed`: `$_SESSION[$name]` 조회
- `header(string $name): string`: 현재 요청의 HTTP 헤더 단일 문자열(`getHeaderLine`) 조회
- `cookie(string $name, ?string $default = null): ?string`: 현재 요청의 쿠키(`getCookieParams`) 조회
- `get(string $name, ?string $default = null): null|string|array`: 현재 요청의 Query 파라미터(`getQueryParams`) 조회
- `post(string $name, ?string $default = null): null|string|array`: 현재 요청의 Parsed Body(`getParsedBody`) 조회

---

## 2. Request (`FFP\Interfaces\Route\Request`)
`\Psr\Http\Message\ServerRequestInterface`를 확장하는 요청 래퍼 인터페이스입니다. 구현체는 `FFP\DTO\Http\Request`, `FFP\DTO\Cli\Request`이며 공통 추상 클래스 `FFP\Implements\Route\Request`를 상속합니다.

### 프로퍼티 (Read-only)
- `context` (`\FFP\App`): 애플리케이션 인스턴스
- `request` (`\Psr\Http\Message\ServerRequestInterface`): 원본 PSR-7 요청 객체

### FFP 확장 메서드
- `getParams(): array`: 파싱된 요청 파라미터 반환 (빈 문자열 `''`은 `null`로 정규화)
  - `FFP\DTO\Http\Request`: `GET`(Query), `POST`(`application/json` 또는 ParsedBody), `HEAD`/`OPTIONS`/`PUT`/`PATCH`/`DELETE`(`application/json` 또는 `application/x-www-form-urlencoded`)
  - `FFP\DTO\Cli\Request`: URI 쿼리 파라미터 + `$context->argv` 병합
- `getReferer(): ?string`: `HTTP_REFERER`에서 정규화된 `host[:port][/path]` 반환 (없으면 `null`)
- `getClientIp(): ?string`: `HTTP_X_FORWARDED_FOR` 또는 `REMOTE_ADDR` 반환 (없으면 `null`)

### PSR-7 위임 메서드 (`ServerRequestInterface`)
- `getMethod()`, `getUri()`, `getRequestTarget()`, `getHeaders()`, `getHeader()`, `getHeaderLine()`, `hasHeader()`, `getBody()`, `getServerParams()`, `getCookieParams()`, `getQueryParams()`, `getParsedBody()`, `getUploadedFiles()`, `getAttributes()`, `getAttribute()` 및 `with*` / `without*` 불변 메서드 전체 위임

---

## 3. Response (`FFP\Interfaces\Route\Response`)
응답 생성을 추상화하는 인터페이스입니다. 구현체는 `FFP\DTO\Http\Response`, `FFP\DTO\Cli\Response`(모든 메서드가 빈 `Response` 반환)입니다.

### 프로퍼티 (Read-only)
- `context` (`\FFP\App`): 애플리케이션 인스턴스
- `headers` (`array<string,string|string[]>`): 응답 헤더 목록 (`config`의 `headers`가 기본값)
- `error` (`?\FFP\Interfaces\Response\Error`): `setError()`로 설정된 에러 객체

### 메서드
- `setHeader(string $name, string $value, bool $replace = true): void`: 응답 헤더 설정 (`$replace = false`일 때 기존 헤더에 값 추가)
- `setError(\FFP\Interfaces\Response\Error $error): void`: 에러 객체 설정 (이후 응답 메서드 호출 시 에러 로그 기록 후 `TextResponse` 반환)
- `view(string $path, array $res = array(), bool $return = false): string|\Psr\Http\Message\ResponseInterface`: `views/{$path}.twig` 렌더링 (`$return = true`면 HTML 문자열 반환, `false`면 `HtmlResponse` 반환)
- `json(array $res = array()): \Psr\Http\Message\ResponseInterface`: `JsonResponse` 반환 (`DEFAULT_JSON_FLAGS | JSON_UNESCAPED_UNICODE`)
- `text(string $msg): \Psr\Http\Message\ResponseInterface`: `TextResponse` 반환
- `redirect(string $path, Status $status = Status::SEE_OTHER): \Psr\Http\Message\ResponseInterface`: `RedirectResponse` 반환
- `goBack(?string $msg, Status $status = Status::FORBIDDEN): \Psr\Http\Message\ResponseInterface`: 선택적 `alert()` + `history.back()` 스크립트 `HtmlResponse` 반환
- `file(string $path, bool $attach = false, ?string $fileName = null): \Psr\Http\Message\ResponseInterface`: 파일 스트림 응답 반환 (미존재·읽기 불가 시 `NotFound` 에러 응답, `$attach = true`면 첨부 다운로드 헤더 설정)

---

## 4. Router & Strategy

FFP는 **League Route** (`league/route ^7.0`)와 **League Container** (`league/container ^5.0`)를 사용합니다.

### `FFP\Route\Http` (`system/route/http.php`)
- `ROUTER` (`\League\Route\Router`): HTTP 라우터 인스턴스 (기본 전략: `WEB_STRATEGY`)
- `CONTAINER` (`\League\Container\Container`): `\FFP\App` 공유 등록 + `ReflectionContainer` 위임
- `WEB_STRATEGY` (`\FFP\Strategies\WebStrategy`): 일반 웹/뷰 라우트용 전략
- `API_STRATEGY` (`\FFP\Strategies\ApiStrategy`): JSON API 라우트용 전략 (`DEFAULT_JSON_FLAGS | JSON_UNESCAPED_UNICODE`)

### `FFP\Route\Cli` (`system/route/cli.php`)
- `ROUTER` (`\League\Route\Router`): CLI 라우터 인스턴스 (기본 전략: `CLI_STRATEGY`, 내장 `/__session_gc` 라우트 포함)
- `CONTAINER` (`\League\Container\Container`): `\FFP\App` 공유 등록 + `ReflectionContainer` 위임
- `CLI_STRATEGY` (`\FFP\Strategies\CliStrategy`): CLI 라우트용 전략


---

## 5. `FFP\Core\Controller`
모든 컨트롤러의 부모 클래스입니다. 생성자에서 `\FFP\App`을 주입받아 환경에 맞는 `Request`/`Response` DTO를 자동 생성합니다.

### 프로퍼티 (Read-only)
- `context` (`\FFP\App`): `App` 인스턴스
- `request` (`\FFP\Interfaces\Route\Request`): 현재 요청 객체
- `response` (`\FFP\Interfaces\Route\Response`): 현재 응답 객체

### 메서드
- `getParam(string $key, ?\FFP\Enums\Val\Type $type = null, mixed $default = null, ?bool $xss = null): mixed`: 요청 파라미터 추출·타입 변환·기본값 적용·XSS 이스케이프
- `getFile(string $key): null|array|\Psr\Http\Message\UploadedFileInterface`: 업로드 파일 객체 반환
- `getModel(string $model, string $driver = 'default'): \FFP\Core\Model`: 지정된 DB 드라이버가 주입된 모델 인스턴스 반환 (드라이버 미존재 시 `\FFP\Errors\Controller` 예외)
- `xssEscape(string $arg): string`: `htmlspecialchars($arg, ENT_QUOTES | ENT_HTML5)`
- `xssUnescape(string $arg): string`: `htmlspecialchars_decode($arg, ENT_QUOTES | ENT_HTML5)`

---

## 6. `FFP\Core\Model`
모든 모델의 부모 클래스입니다. 연결된 DB 드라이버 메서드를 직접 위임합니다.

### 주요 메서드
- `isConnected(): bool`
- `beginTransaction(\FFP\Enums\Database\Transaction $transactionMode): void` (`Transaction::R` 또는 `Transaction::W`)
- `inTransaction(): bool`, `commit(): void`, `rollback(): void`
- `query(string $sql, ?array $param = null): void`
- `where(\FFP\Enums\Database\Operator $operator, string $sql, ?array $param = null): void`
- `set(string $sql, ?array $param = null): void`
- `select(?\FFP\Interfaces\Database\SelectOption $option = null): void`, `insert(): void`, `update(): void`, `delete(): void`
- `fetch(int $mode = \PDO::FETCH_ASSOC): mixed`, `fetchAll(int $mode = \PDO::FETCH_ASSOC): array`
- `lastInsertId(?string $name = null): string`, `rowCount(): int`
- `errorCode(): ?string`, `errorInfo(): array`

---

## 7. `FFP\Logger`
HTTP(FrankenPHP)에서는 `frankenphp_log()`를, CLI에서는 레벨별 컬러 포맷(`STDOUT`/`STDERR`)으로 로그를 출력하는 정적 로거입니다.

- `Logger::log(string $message, int $level = FRANKENPHP_LOG_LEVEL_INFO, array $context = array()): void`
- `Logger::debug(string $message, array $context = array()): void`
- `Logger::info(string $message, array $context = array()): void`
- `Logger::warn(string $message, array $context = array()): void`
- `Logger::error(string $message, array $context = array()): void`

---

## 8. Errors & Enums

### 예외 클래스 (`FFP\Errors\*`)
- 응답 에러 (`FFP\Interfaces\Response\Error` 구현):
  - `\FFP\Errors\Response\Unauthorized` (401)
  - `\FFP\Errors\Response\Forbidden` (403)
  - `\FFP\Errors\Response\NotFound` (404)
  - `\FFP\Errors\Response\MethodNotAllowed` (405)
  - `\FFP\Errors\Response\InternalServerError` (500)
- 시스템/드라이버 에러:
  - `\FFP\Errors\Controller`
  - `\FFP\Errors\Database\Driver`

### Enum (`FFP\Enums\*`)
- `\FFP\Enums\Response\Status`: `OK` (200), `MOVED_PERMANENTLY` (301), `FOUND` (302), `SEE_OTHER` (303), `PERMANENT_REDIRECT` (308), `UNAUTHORIZED` (401), `FORBIDDEN` (403), `NOT_FOUND` (404), `METHOD_NOT_ALLOWED` (405), `INTERNAL_SERVER_ERROR` (500)
- `\FFP\Enums\Val\Type`: `STRING`, `INT`, `FLOAT`, `BOOL` (`setType(mixed $var): mixed`)
- `\FFP\Enums\Database\Operator`: `AND`, `OR`
- `\FFP\Enums\Database\Transaction`: `R` (읽기), `W` (쓰기)

---

## 9. `Utils\Pagination`
데이터 페이징 처리를 위한 유틸리티 클래스입니다.

### 프로퍼티 (Read-only)
- `offset` (`int`): SQL `OFFSET` 값
- `rows` (`int`): 페이지당 행 수
- `pages` (`int`): 페이징 바에 노출할 페이지 번호 개수
- `page` (`int`): 현재 페이지 번호
- `totRows` (`?int`): 전체 데이터 행 수
- `startPage` (`?int`): 현재 페이징 바의 시작 페이지 번호
- `endPage` (`?int`): 현재 페이징 바의 마지막 페이지 번호

### 메서드
- `__construct(array $data)`: `['rows' => int, 'pages' => int, 'page' => int]` 배열로 초기화
- `setTotRows(int $totRows): void`: 전체 행 수 설정 및 페이징 수치 계산
- `toArray(): array`: `total`, `offset`, `page`, `startPage`, `endPage`, `pageList`, `prevPage`?, `nextPage`? 배열 반환
