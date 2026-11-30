<?php
/**
 * PHP 내장 서버용 라우터 — Apache 의 data/.htaccess 가 막는 것을 내장 서버에서도 막는다.
 * 내장 서버는 .htaccess 를 읽지 않으므로 이 파일이 없으면 data/session 의 세션 파일이 그대로 열린다.
 * 호스팅(Apache)에서는 쓰지 않는다 — 그누보드 설치가 만든 data/.htaccess 가 같은 일을 한다.
 */
$uri = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$uri = str_replace('\\', '/', $uri);

function bsns_router_deny(): void
{
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo '403 Forbidden';
    exit;
}

// 숨김 파일·폴더(.git, .env, .htaccess …)
if (preg_match('#/\.#', $uri)) {
    bsns_router_deny();
}
// 상위 폴더 이동
if (strpos($uri, '..') !== false) {
    bsns_router_deny();
}
// data/ : 세션·로그·캐시 폴더 전체, 실행 가능한 파일과 SVG
if (preg_match('#^/data(/|$)#i', $uri)) {
    if (preg_match('#^/data/(session|log|tmp|cache|bsns_private)(/|$)#i', $uri)) {
        bsns_router_deny();
    }
    if (preg_match('/\.(htaccess|htpasswd|php\d?|pht|phtml?|s?html?|inc|cgi|pl|phar|svgz?)$/i', $uri)) {
        bsns_router_deny();
    }
}
// 설치가 끝난 뒤의 install/ (그누보드도 재설치를 막지만 한 번 더 막는다)
if (preg_match('#^/install(/|$)#i', $uri) && is_file(__DIR__ . '/../www/data/dbconfig.php') && getenv('BSNS_ALLOW_INSTALL') !== '1') {
    bsns_router_deny();
}

return false; // 나머지는 내장 서버가 그대로 처리(정적 파일·PHP 실행)
