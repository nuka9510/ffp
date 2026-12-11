# FFP (FrankenPHP Framework Project)

[![LICENSE][license]][license-url]
[![GITHUB-VERSION][github-version]][github-version-url]
[![PACKAGIST-VERSION][packagist-version]][packagist-version-url]
![GITHUB-LAST-COMMIT][github-last-commit]
![GITHUB-CODE-SIZE][github-code-size]
![PACKAGIST-DOWNLOADS][packagist-downloads]
![TOP-LANGUAGE][top-language]

[license]: https://img.shields.io/badge/license-MIT-green
[license-url]: LICENSE

[github-version]: https://img.shields.io/github/v/tag/nuka9510/ffp?logo=github
[github-version-url]: https://github.com/nuka9510/ffp/tags

[packagist-version]: https://img.shields.io/packagist/v/nuka9510/ffp?logo=packagist
[packagist-version-url]: https://packagist.org/packages/nuka9510/ffp

[github-last-commit]: https://img.shields.io/github/last-commit/nuka9510/ffp?logo=github
[github-code-size]: https://img.shields.io/github/languages/code-size/nuka9510/ffp?logo=github
[packagist-downloads]: https://img.shields.io/packagist/dt/nuka9510/ffp?logo=packagist
[top-language]: https://img.shields.io/github/languages/top/nuka9510/ffp

FFP는 **FrankenPHP** 워커 모드에 최적화된 경량 MVC PHP 프레임워크입니다.

## 주요 특징
- **FrankenPHP 워커 모드(Worker Mode) 최적화**: 상주형 워커 프로세스 실행 및 요청 단위 리소스(DB·세션·요청 컨텍스트) 자동 정리 지원
- **League Route & PSR-7/PSR-15 기반 라우팅**: `league/route`, `league/container`, `laminas-diactoros`, `laminas-httphandlerrunner` 기반의 표준 HTTP/CLI 라우팅, DI 컨테이너 및 스트림 응답 출력
- **전략(Strategy) 분리**: `WebStrategy`, `ApiStrategy`, `CliStrategy`를 통한 리플렉션 기반 라우트 파라미터 타입 바인딩 및 응답 처리
- **Twig 템플릿 엔진**: `twig/twig` 기반 뷰 렌더링 및 프로필별(`dev`/`prod`) 디버그·캐시 설정 지원
- **다중 PDO 데이터베이스 드라이버**: MySQL/MariaDB, PostgreSQL, MSSQL, Oracle, SQLite 드라이버 및 트랜잭션/잠금 제어
- **HTTP & CLI 통합 핸들링**: 단일 진입점(`system/index.php`)에서 HTTP 요청과 CLI 명령 처리

---

## 문서 가이드
FFP 프레임워크 사용을 위한 상세 문서를 제공합니다.

- **[종합 개발 가이드](docs/development.md)**: 라우팅(League Route), Strategy, PSR-15 미들웨어, MVC(Controller/Model/Twig View), 에러 처리
- **[환경 설정 가이드](docs/environment.md)**: `.env`, 프로필별 애플리케이션(`config/`) 및 데이터베이스(`databases/`) 설정, Twig 캐시/Docker 크론 설정
- **[Database 드라이버 지원 현황](docs/database_drivers.md)**: 지원 DBMS 드라이버 목록 및 잠금/트랜잭션 동작
- **[Database CRUD 가이드](docs/database_crud.md)**: Model을 통한 SELECT/INSERT/UPDATE/DELETE 및 트랜잭션 사용법
- **[API 레퍼런스](docs/api_reference.md)**: `App`, `Request`, `Response`, `Strategy`, `Controller`, `Model`, `Logger`, `Errors`/`Enums`, `Pagination` 명세
- **[유틸리티 가이드](docs/utils.md)**: `Utils\Pagination` 등 공통 유틸리티 사용법

---

## 설치 방법

### FrankenPHP 설치
FFP를 실행하기 위해서는 **FrankenPHP**가 설치되어 있어야 합니다.

- **[FrankenPHP 공식 설치 가이드](https://frankenphp.dev/docs/#getting-started)**

### Composer 설치
FFP 프로젝트 생성 및 의존성 관리를 위해 **Composer**가 필요합니다.

- **[Composer 공식 설치 가이드](https://getcomposer.org/download/)**

### 프로젝트 생성
Composer를 사용하여 새 프로젝트를 생성할 수 있습니다.

```bash
composer create-project nuka9510/ffp <project-name>
```

---

## 실행 방법

### HTTP 서버 실행
FrankenPHP를 사용하여 서버를 구동합니다.

#### Linux / macOS
```bash
# 개발 환경
./run-server.sh --env=.env.dev
```

#### Windows
```batch
# 개발 환경
run-server.bat --env=.env.dev
```

#### Docker (운영 환경)
```bash
docker build -t ffp-app .
docker run -p 8081:8081 ffp-app
```

### CLI 명령 실행
`routes/cli.php`에 정의된 CLI 라우트를 실행합니다. `--key=value`, `--flag`, URI 쿼리 스트링(`?key=value`) 형식으로 인자를 전달할 수 있습니다.

#### Linux / macOS
```bash
# 실행 형식: ./run-cli.sh [PATH] [--env=ENV_FILE] [--key=value] [--flag]
# 예시: 개발 환경에서 / 경로 실행
./run-cli.sh / --env=.env.dev
```

#### Windows
```batch
# 실행 형식: run-cli.bat [PATH] [--env=ENV_FILE] [--key=value] [--flag]
# 예시: 개발 환경에서 / 경로 실행
run-cli.bat / --env=.env.dev
```