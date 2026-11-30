# 서드파티 고지

이 저장소의 **팀모카가 새로 작성한 코드**는 루트의 `LICENSE`(MIT)를 따릅니다. 그 밖의 구성 요소는 아래 각자의 라이선스를 따릅니다.

## 그누보드5 (GNU Board 5) — LGPL-2.1

- 판: 5.6.57 (https://github.com/gnuboard/gnuboard5 릴리스 zip, SHA-256 `a2a004e8758206ccf5624faecd3d2310de2229a5a085bcfe945fb478bbb887ea`)
- 저작자: (주)에스아이알소프트 — https://sir.kr
- 라이선스: GNU Lesser General Public License 2.1 — 전문 [`www/LICENSE.txt`](www/LICENSE.txt)
- 적용 범위: `www/` 아래의 그누보드 원본 파일 전체(그누보드가 함께 배포하는 jQuery·Font Awesome·PHPMailer·HTMLPurifier·SmartEditor 등 각 구성 요소는 그 폴더의 라이선스 파일을 따름)
- 원본 대비 변경은 첫 커밋(`chore: 그누보드 5.6.57 원본`)과의 diff 로 볼 수 있습니다.

### 그누보드 파일을 고치거나 바탕으로 만든 파일(LGPL-2.1 유지)

LGPL 제2조에 따라 각 파일 첫머리에 고친 사실과 날짜를 적었습니다.

| 파일 | 원본 | 내용 |
|---|---|---|
| `www/config.php` | `config.php` | `G5_DB_ENGINE` = InnoDB, `G5_DB_CHARSET` = utf8mb4 |
| `www/theme/beautyloop/head.sub.php` | `theme/basic/head.sub.php` | viewport 항상 출력, og·CSRF meta, 테마 CSS/JS |
| `www/theme/beautyloop/theme.config.php` | `theme/basic/theme.config.php` | 반응형 단일 테마 설정 |
| `www/theme/beautyloop/skin/member/basic/register_form.skin.php` | 같은 경로(basic 테마) | 피부 타입 칸 |
| `www/theme/beautyloop/skin/member/basic/login.skin.php` | 같은 경로(basic 테마) | 로고·한 줄 소개 |
| `www/theme/beautyloop/skin/board/sns/view_comment.skin.php` | `theme/basic/skin/board/basic/view_comment.skin.php` | 화면·채택·신고·블라인드 |
| `www/theme/beautyloop/skin/board/sns/write.skin.php` | `theme/basic/skin/board/basic/write.skin.php` | 사진 여러 장·투표 칸 |
| `www/theme/beautyloop/skin/*`(그 밖), `css/default.css`, `img/*` | `theme/basic/…` | 그대로 복사 |

### 팀모카가 새로 작성한 파일(MIT)

`www/plugin/bsns/` · `www/extend/bsns.extend.php` · `www/sns/` · `www/adm/bsns_*.php` ·
`www/theme/beautyloop/`의 `head.php` · `tail.php` · `index.php` · `sns/` · `css/beautyloop.css` · `js/beautyloop.js` · `skin/board/sns/list.skin.php` · `skin/board/sns/view.skin.php` · `img/favicon.svg`,
`scripts/` · `config/php.ini` · `config/my.ini` · `docs/` · `README.md`

이 파일들은 그누보드의 함수·hook 을 사용하는 저작물이며(LGPL 제5조), 그누보드 자체를 고치지 않습니다.

## 시드 이미지

`www/plugin/bsns/seed/img/` — `photo-*`·`avatar-*`·`banner-skin` 은 팀모카 「뷰티루프」 데모 이미지
([javakorea/beauty-loop-community](https://github.com/javakorea/beauty-loop-community), MIT)를 잘라 만든 것이고,
`art-*`·`banner-challenge` 는 `scripts/make-seed-images.php` 가 GD 로 그린 그림입니다.

## 실행 환경(저장소에 포함하지 않음)

`runtime/` 에 따로 받는 PHP(PHP License 3.01, https://www.php.net)와 MariaDB(GPL-2.0, https://mariadb.org)는 이 저장소에 들어 있지 않습니다.
