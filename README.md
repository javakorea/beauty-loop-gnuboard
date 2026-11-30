# 뷰티루프 — 그누보드5 기반 뷰티·자기관리 SNS 커뮤니티

[![Sponsor](https://img.shields.io/badge/Sponsor-%E2%9D%A4-ea4aaa?logo=githubsponsors)](https://github.com/sponsors/javakorea)

**데모:** <https://mocaphp.mycafe24.com/> (샘플 데이터가 들어 있는 시험 사이트)

그누보드 5.6.57(PHP + MariaDB/MySQL) 위에 SNS 기능(피드·팔로우·좋아요·북마크·투표·답변 채택·신고·알림·기록·챌린지)을
**플러그인 + 테마 + hook** 으로 얹은 반응형 커뮤니티입니다. 그누보드 원본 파일은 `config.php` 두 줄(InnoDB·utf8mb4)만 바꿨습니다.

| 문서 | 내용 |
|---|---|
| [docs/운영매뉴얼.md](docs/운영매뉴얼.md) | 관리자용 — 회원·게시글·신고·카테고리·공지·배너·챌린지·통계 |
| [docs/호스팅-배포.md](docs/호스팅-배포.md) | PHP 호스팅(예: cafe24)에 올리는 법, 업데이트·백업 |

## 1. 구성

```
beauty-sns/
├─ www/                      ← 웹 루트(호스팅에 올리는 것은 이 폴더 안)
│  ├─ (그누보드 5.6.57 원본)
│  ├─ plugin/bsns/           ← SNS 기능(데이터·규칙): bsns.lib.php · install.php · seed.php · seed/img
│  ├─ extend/bsns.extend.php ← 그누보드 hook 연결(글·댓글 저장, 삭제, 관리자 메뉴)
│  ├─ sns/                   ← SNS 화면 주소(프로필·검색·알림·마이페이지·기록·챌린지) + sns/ajax/*
│  ├─ adm/bsns_*.php         ← 관리자 › 뷰티 SNS 화면 7개
│  └─ theme/beautyloop/      ← 디자인(헤더·3단 레이아웃·카드·게시판 스킨 skin/board/sns·회원 스킨)
├─ scripts/                  ← 로컬 실행·설치·시드·배포 스크립트
├─ config/                   ← php.ini · my.ini (local.env · ftp.netrc 는 git 밖)
├─ runtime/ downloads/ data/ logs/   ← git 밖(내려받은 PHP·MariaDB, DB 데이터, 로그)
└─ docs/
```

**화면과 기능이 나뉘어 있습니다.** 고객 시안이 오면 `theme/beautyloop` 을 복사해 새 테마를 만들고
`css/` · `head.php` · `tail.php` · `sns/*.skin.php` · `skin/board/sns/*` 만 바꾸면 됩니다(관리자 › 환경설정 › 테마설정에서 선택).
`plugin/bsns` · `sns/*.php` 는 그대로 둡니다.

## 2. 로컬에서 띄우기(Windows)

필요한 것은 압축 파일 세 개뿐입니다(설치 프로그램 없음, 이 폴더 안에만 풀림).

| 받을 것 | 공식 출처 | 풀 위치 |
|---|---|---|
| PHP 8.4 NTS x64 zip | https://windows.php.net/download/ | `runtime/php/` |
| MariaDB 11.4 LTS winx64 zip | https://mariadb.org/download/ | `runtime/mariadb/` (zip 안의 `mariadb-11.4.x-winx64` 폴더 내용) |

```powershell
powershell -ExecutionPolicy Bypass -File scripts\setup.ps1     # 처음 한 번: DB 초기화 → 그누보드 설치 → SNS 설치 → 샘플 데이터
powershell -ExecutionPolicy Bypass -File scripts\start.ps1     # 띄우기  → http://127.0.0.1:8095/
powershell -ExecutionPolicy Bypass -File scripts\stop.ps1      # 내리기
```

- 포트: 웹 8095 · DB 3307(`config/local.env` 의 `BSNS_WEB_PORT` · `BSNS_DB_PORT` 로 바꿈). 웹은 127.0.0.1 에만 열립니다.
- `setup.ps1` 이 `config/local.env` 에 DB·관리자 비밀번호를 무작위로 만듭니다. **관리자 계정 = `BSNS_ADMIN_ID` / `BSNS_ADMIN_PASS`.**
- 시험 회원 8명(soyun · lumi · hari · dawon · minji · grace · jiho · tester)의 비밀번호는 `config/local.env` 의 `BSNS_SEED_PASSWORD`(setup.ps1 이 무작위로 만듦)이며, 관리자 › 뷰티 SNS › SNS 설정에도 최고관리자에게만 보입니다. 소스에는 비밀번호가 없습니다.
- 내장 서버(PHP `-S`)는 `.htaccess` 를 읽지 않아 `scripts/router.php` 가 `data/session` · 로그 · 실행 파일을 막습니다(호스팅의 Apache 에서는 그누보드의 `data/.htaccess` 가 같은 일을 합니다).
- 로그: `logs/php-server.log` · `logs/php-error.log` · `logs/mariadb.err`

샘플 없이 설치하려면 `setup.ps1 -NoSeed`. 다시 넣으려면 관리자 › 뷰티 SNS › SNS 설정.

## 3. 다른 PC 로 옮기기

1. 저장소를 받습니다(`git clone`). `runtime/` · `data/` · `config/local.env` 는 따라오지 않습니다.
2. 위 표의 PHP·MariaDB zip 을 받아 `runtime/php` · `runtime/mariadb` 에 풉니다.
3. `scripts\setup.ps1` — 새 DB 로 처음부터 설치합니다(샘플 포함).
4. **기존 데이터를 그대로 옮기려면** 원래 PC 에서 `runtime\mariadb\bin\mariadb-dump.exe -h127.0.0.1 -P3307 -uroot -p --databases beautysns > backup.sql`
   과 `www/data/` 폴더(업로드 사진)를 복사해, 새 PC 에서 setup 뒤 `mariadb.exe ... < backup.sql` 로 넣고 `www/data/file` · `www/data/bsns` · `www/data/member_image` 를 덮어씁니다.

## 4. 호스팅에 올리기

[docs/호스팅-배포.md](docs/호스팅-배포.md) — 요약:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\deploy.ps1                 # 파일만(업데이트)
powershell -ExecutionPolicy Bypass -File scripts\deploy.ps1 -Setup -Seed    # 첫 배포: 올린 뒤 SNS 설치 + 샘플
```

`deploy.ps1` 은 `www/` 를 zip 하나로 묶어 **FTP 로그인 1번**에 일회용 풀기 스크립트와 함께 올리고, 서버에서 풀게 합니다
(파일 3,000여 개를 낱개로 올리면 호스팅사가 FTP 접속을 막을 수 있어서). `www/data` 는 올리지 않습니다(서버의 업로드·DB 설정 보존).

## 5. 그누보드 업데이트

`www/` 의 그누보드 원본 파일만 새 판으로 덮고, 아래는 덮지 않습니다.

- `config.php` 의 두 줄(`G5_DB_ENGINE` = `InnoDB`, `G5_DB_CHARSET` = `utf8mb4`) — 새 판 config.php 에 다시 적용
- `plugin/bsns/` · `extend/bsns.extend.php` · `sns/` · `adm/bsns_*.php` · `theme/beautyloop/` (모두 새로 만든 파일이라 원본과 겹치지 않음)

첫 커밋(`chore: 그누보드 5.6.57 원본`)과의 diff 가 곧 커스텀 범위입니다.

## 6. 보안 요약

- 쓰기 요청(좋아요·저장·팔로우·투표·채택·신고·알림 읽음·챌린지·기록)은 모두 POST + CSRF 토큰(`X-BSNS-Token`, 세션 단위) + 로그인 확인
- 글·댓글 쓰기는 그누보드 토큰·금지어·지연 시간 검사를 그대로 사용, 관리자 화면은 그누보드 관리자 토큰
- 출력은 모두 HTML 이스케이프(본문의 `<script>` 는 글자로 보임), 해시태그 링크는 이스케이프 뒤에 붙임
- 업로드: SNS 게시판은 이미지(JPG·PNG·WebP·GIF)만 — 확장자·MIME(fileinfo)·이미지 해석(getimagesize)을 모두 확인,
  기록·배너 사진은 GD 로 다시 인코딩해 저장(숨은 코드·EXIF 위치정보 제거, 회전값 반영), 파일명은 무작위
- 이미지: 카드용 썸네일(그누보드 thumbnail) + `loading="lazy"`

## 7. 라이선스

팀모카가 새로 작성한 코드는 [MIT](LICENSE), 그누보드5 와 그것을 바탕으로 고친 파일은 LGPL-2.1 입니다 — [THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md).

## 후원

이 프로젝트가 도움이 되셨다면 후원으로 개발을 응원해 주세요. 후원금은 유지보수와 새 기능 개발에 쓰입니다.

[![Sponsor](https://img.shields.io/badge/Sponsor-%E2%9D%A4-ea4aaa?logo=githubsponsors)](https://github.com/sponsors/javakorea)
→ <https://github.com/sponsors/javakorea>
