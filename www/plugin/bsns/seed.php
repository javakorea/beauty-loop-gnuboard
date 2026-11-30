<?php
/**
 * 뷰티 SNS 시드(시험 계정 · 샘플 데이터)
 * 부르는 곳: scripts/seed.php(CLI) · 관리자 › 뷰티 SNS › SNS 설정 › [샘플 데이터 넣기] · 배포 일회용 실행기
 *
 * 시험 계정(모두 같은 비밀번호 — 운영 전에 관리자 › 회원관리에서 삭제하거나 비밀번호를 바꾼다)
 *   soyun · lumi · hari · dawon · minji · grace · jiho · tester
 * 비밀번호는 소스에 적지 않는다: 로컬은 config/local.env 의 BSNS_SEED_PASSWORD(scripts/_bootstrap.php 가 상수로 넘김),
 * 없으면 무작위로 만들어 SNS 설정(seed_password)에 남기고 관리자 › 뷰티 SNS › SNS 설정에서 최고관리자에게만 보여 준다.
 * 한 번만 넣는다(설정 seeded). 다시 넣으려면 seed 글을 지우고 bsns_seed(…, true).
 */
if (!defined('_GNUBOARD_')) exit;

function bsns_seed_password()
{
    if (defined('BSNS_SEED_PASSWORD') && BSNS_SEED_PASSWORD !== '') return BSNS_SEED_PASSWORD;
    $pw = bsns_cfg('seed_password');
    if (!$pw) {
        $pw = 'bl-' . bin2hex(random_bytes(5));
        bsns_set_cfg('seed_password', $pw);
    }
    return $pw;
}

/** NOT NULL·기본값 없는 컬럼을 빈 값으로 채워 넣는 insert(호스팅 DB 가 strict 모드여도 들어가게) */
function bsns_seed_insert($table, $fields)
{
    static $cols = array();
    if (!isset($cols[$table])) {
        $cols[$table] = array();
        $r = sql_query(" show columns from `$table` ");
        while ($c = sql_fetch_array($r)) {
            if ($c['Null'] === 'NO' && $c['Default'] === null && strpos($c['Extra'], 'auto_increment') === false) {
                $cols[$table][$c['Field']] = preg_match('/int|decimal|float|double/i', $c['Type']) ? 0 : (preg_match('/datetime/i', $c['Type']) ? '0000-00-00 00:00:00' : (preg_match('/^date/i', $c['Type']) ? '0000-00-00' : ''));
            }
        }
    }
    $fields = array_merge($cols[$table], $fields);
    $set = array();
    foreach ($fields as $k => $v) $set[] = "`$k` = '" . sql_real_escape_string((string) $v) . "'";
    sql_query(" insert into `$table` set " . implode(', ', $set));
    return sql_insert_id();
}
function bsns_seed_time($days_ago)
{
    return date('Y-m-d H:i:s', time() - (int) round($days_ago * 86400));
}
function bsns_seed_member($id, $nick, $skin, $bio, $avatar, $days_ago)
{
    global $g5;
    $e = sql_real_escape_string($id);
    $old = sql_fetch(" select mb_id from {$g5['member_table']} where mb_id = '$e' ");
    if (!empty($old['mb_id'])) return;
    $t = bsns_seed_time($days_ago);
    bsns_seed_insert($g5['member_table'], array(
        'mb_id' => $id, 'mb_password' => get_encrypt_string(bsns_seed_password()), 'mb_name' => $nick, 'mb_nick' => $nick,
        'mb_nick_date' => substr($t, 0, 10), 'mb_email' => $id . '@beautysns.test', 'mb_level' => 2, 'mb_profile' => $bio, 'mb_1' => $skin,
        'mb_datetime' => $t, 'mb_today_login' => bsns_seed_time(mt_rand(0, 30) / 10), 'mb_ip' => '127.0.0.1', 'mb_login_ip' => '127.0.0.1',
        'mb_email_certify' => $t, 'mb_open' => 1, 'mb_open_date' => substr($t, 0, 10), 'mb_mailling' => 0, 'mb_sms' => 0, 'mb_point' => 0,
    ));
    insert_point($id, 100, '회원가입 축하', '@member', $id, '회원가입'); // 포인트 내역에도 남게(그누보드 가입과 같게)
    if ($avatar && is_file($avatar)) {
        $dir = G5_DATA_PATH . '/member_image/' . substr($id, 0, 2);
        if (!is_dir($dir)) { @mkdir($dir, G5_DIR_PERMISSION, true); @chmod($dir, G5_DIR_PERMISSION); }
        copy($avatar, $dir . '/' . get_mb_icon_name($id) . '.gif');
    }
}
function bsns_seed_post($bo, $mb_id, $ca, $subject, $content, $images, $days_ago, $hit = 0)
{
    global $g5;
    $wt = $g5['write_prefix'] . $bo;
    $m = get_member($mb_id, 'mb_nick, mb_email');
    $t = bsns_seed_time($days_ago);
    $id = bsns_seed_insert($wt, array(
        'wr_num' => get_next_num($wt), 'wr_reply' => '', 'wr_comment' => 0, 'wr_comment_reply' => '', 'ca_name' => $ca, 'wr_option' => '',
        'wr_subject' => $subject, 'wr_content' => $content, 'wr_hit' => $hit, 'wr_good' => 0, 'wr_nogood' => 0, 'mb_id' => $mb_id,
        'wr_password' => '', 'wr_name' => $m['mb_nick'], 'wr_email' => $m['mb_email'], 'wr_datetime' => $t, 'wr_last' => $t, 'wr_ip' => '127.0.0.1', 'wr_is_comment' => 0,
    ));
    sql_query(" update $wt set wr_parent = '$id' where wr_id = '$id' ");
    sql_query(" insert into {$g5['board_new_table']} set bo_table = '$bo', wr_id = '$id', wr_parent = '$id', bn_datetime = '$t', mb_id = '" . sql_real_escape_string($mb_id) . "' ");
    $dir = G5_DATA_PATH . '/file/' . $bo;
    if (!is_dir($dir)) { @mkdir($dir, G5_DIR_PERMISSION, true); @chmod($dir, G5_DIR_PERMISSION); }
    $n = 0;
    foreach ($images as $img) {
        $src = BSNS_PATH . '/seed/img/' . $img . '.jpg';
        if (!is_file($src)) continue;
        $name = bin2hex(random_bytes(16)) . '.jpg';
        copy($src, $dir . '/' . $name);
        $sz = getimagesize($src);
        bsns_seed_insert($g5['board_file_table'], array('bo_table' => $bo, 'wr_id' => $id, 'bf_no' => $n, 'bf_source' => $img . '.jpg', 'bf_file' => $name,
            'bf_download' => 0, 'bf_content' => '', 'bf_filesize' => filesize($src), 'bf_width' => $sz[0], 'bf_height' => $sz[1], 'bf_type' => $sz[2], 'bf_datetime' => $t));
        $n++;
    }
    if ($n) sql_query(" update $wt set wr_file = '$n' where wr_id = '$id' ");
    sql_query(" update {$g5['board_table']} set bo_count_write = bo_count_write + 1 where bo_table = '$bo' ");
    bsns_save_tags($bo, $id, $subject . "\n" . $content);
    sql_query(" update {$g5['bsns_tag_table']} set tg_datetime = '$t' where bo_table = '$bo' and wr_id = '$id' ");
    return $id;
}
function bsns_seed_comment($bo, $wr_id, $mb_id, $content, $parent_id = 0, $hours_after = 1)
{
    global $g5;
    $wt = $g5['write_prefix'] . $bo;
    $post = sql_fetch(" select * from $wt where wr_id = '$wr_id' ");
    $m = get_member($mb_id, 'mb_nick, mb_email');
    $t = date('Y-m-d H:i:s', min(time(), strtotime($post['wr_datetime']) + (int) ($hours_after * 3600)));
    if ($parent_id) {
        $p = sql_fetch(" select wr_comment, wr_comment_reply, mb_id from $wt where wr_id = '$parent_id' ");
        $num = (int) $p['wr_comment'];
        $len = strlen($p['wr_comment_reply']) + 1;
        $cnt = sql_fetch(" select count(*) as cnt from $wt where wr_parent = '$wr_id' and wr_comment = '$num' and wr_is_comment = 1 and length(wr_comment_reply) = $len and wr_comment_reply like '" . sql_real_escape_string($p['wr_comment_reply']) . "%' ");
        $reply = $p['wr_comment_reply'] . chr(ord('A') + (int) $cnt['cnt']);
    } else {
        $mx = sql_fetch(" select max(wr_comment) as mx from $wt where wr_parent = '$wr_id' and wr_is_comment = 1 ");
        $num = (int) $mx['mx'] + 1;
        $reply = '';
    }
    $cid = bsns_seed_insert($wt, array(
        'wr_num' => $post['wr_num'], 'wr_reply' => '', 'wr_parent' => $wr_id, 'wr_is_comment' => 1, 'wr_comment' => $num, 'wr_comment_reply' => $reply,
        'ca_name' => '', 'wr_option' => '', 'wr_subject' => '', 'wr_content' => $content, 'mb_id' => $mb_id, 'wr_password' => '',
        'wr_name' => $m['mb_nick'], 'wr_email' => $m['mb_email'], 'wr_datetime' => $t, 'wr_last' => '', 'wr_ip' => '127.0.0.1',
    ));
    $c = sql_fetch(" select count(*) as cnt from $wt where wr_parent = '$wr_id' and wr_is_comment = 1 ");
    sql_query(" update $wt set wr_comment = '{$c['cnt']}', wr_last = '$t' where wr_id = '$wr_id' ");
    sql_query(" insert into {$g5['board_new_table']} set bo_table = '$bo', wr_id = '$cid', wr_parent = '$wr_id', bn_datetime = '$t', mb_id = '" . sql_real_escape_string($mb_id) . "' ");
    sql_query(" update {$g5['board_table']} set bo_count_comment = bo_count_comment + 1 where bo_table = '$bo' ");
    // 알림(실제 댓글 저장 hook 과 같은 규칙)
    $type = $bo === bsns_qna_board() ? 'answer' : 'comment';
    if ($parent_id) {
        bsns_notify($p['mb_id'], $mb_id, 'reply', $bo, $wr_id, $cid, $post['wr_subject']);
        if ($post['mb_id'] !== $p['mb_id']) bsns_notify($post['mb_id'], $mb_id, $type, $bo, $wr_id, $cid, $post['wr_subject']);
    } else {
        bsns_notify($post['mb_id'], $mb_id, $type, $bo, $wr_id, $cid, $post['wr_subject']);
    }
    return $cid;
}

function bsns_seed($say = null, $force = false)
{
    global $g5, $config;
    if (!is_callable($say)) $say = function ($m) {};
    if (bsns_cfg('seeded') && !$force) { $say('샘플 데이터가 이미 들어 있습니다(건너뜀).'); return false; }
    mt_srand(20261130);
    $img = BSNS_PATH . '/seed/img';

    /* 회원 */
    $members = array(
        array('soyun', '소윤', '건성', "수분 루틴을 기록해요 · 건성 피부 7년차", '', 40),
        array('lumi', '루미', '복합성', "색조와 퍼스널컬러 이야기", "$img/avatar-2.jpg", 38),
        array('hari', '하리', '민감성', "작은 습관 챌린지 중 🌱", '', 35),
        array('dawon', '다원', '지성', "두피·헤어 케어 덕후", '', 30),
        array('minji', '민지', '중성', "주말마다 셀프 네일", '', 25),
        array('grace', '그레이스', '건성', "50대, 피부 관리가 지금 제일 즐거워요", "$img/avatar-1.jpg", 22),
        array('jiho', '지호', '지성', "남자 스킨케어 입문 3개월 차", '', 18),
        array('tester', '테스트회원', '복합성', "기능 점검용 시험 계정", '', 10),
    );
    foreach ($members as $m) bsns_seed_member($m[0], $m[1], $m[2], $m[3], $m[4], $m[5]);
    $say('시험 회원 ' . count($members) . '명');

    /* 글 — 피드 */
    $P = array();
    $P['f1'] = bsns_seed_post('feed', 'soyun', '스킨케어', '요즘 정착한 아침 보습 루틴', "세안 후 토너 한 겹, 수분 크림, 선크림 순서로 가볍게 마무리해요.\n토너는 손바닥으로 눌러 주듯 흡수시키는 게 포인트!\n여러분의 아침 루틴도 궁금해요 #아침루틴 #보습케어", array('art-routine', 'photo-skincare-products'), 0.15, 214);
    $P['f2'] = bsns_seed_post('feed', 'lumi', '메이크업', '요즘 손이 가는 로즈 컬러 조합', "채도가 낮은 로즈 틴트에 살구빛 블러셔를 얹으면 차분한 데일리 메이크업이 돼요.\n입술 안쪽만 진하게 바르고 손가락으로 펴 주면 자연스러워요. #데일리메이크업 #립조합", array('photo-tints', 'photo-swatch', 'photo-lipstick'), 0.4, 188);
    $P['f3'] = bsns_seed_post('feed', 'grace', '스킨케어', '50대 피부, 크림은 손끝으로 두드려요', "문지르지 않고 약지로 톡톡 두드리면 다음 날 피부결이 달라요.\n나이 들수록 '덜 자극'이 답이더라고요. #안티에이징 #보습케어", array('photo-skincare-face'), 0.9, 302);
    $P['f4'] = bsns_seed_post('feed', 'minji', '네일', '이번 주말 셀프 네일 컬러 고르기', "후보는 다섯 가지! 가을이니까 버건디로 갈까 고민 중이에요 💅 #셀프네일", array('art-nail'), 1.4, 96);
    $P['f5'] = bsns_seed_post('feed', 'dawon', '헤어', '두피 오일 한 달 써 본 후기', "샴푸 30분 전에 두피에 바르고 마사지했어요.\n한 달 지나니 두피 당김이 확실히 줄었어요. 다만 지성 두피는 양 조절 필수! #두피케어 #헤어오일", array('art-hair'), 2.1, 120);
    $P['f6'] = bsns_seed_post('feed', 'jiho', '스킨케어', '남자 3단계 루틴, 이거면 충분했어요', "클렌징 → 수분 크림 → 선크림.\n처음엔 이것만 해도 확실히 달라요. 남자분들 겁먹지 마세요 #남자스킨케어 #루틴추천", array('art-cleansing', 'art-cream'), 2.6, 143);
    $P['f7'] = bsns_seed_post('feed', 'hari', '스킨케어', '민감성 피부의 세럼 고르는 법', "성분표 앞쪽 다섯 개만 봐도 절반은 걸러져요.\n향료·에탄올이 앞쪽에 있으면 일단 패스. 패치 테스트는 귀 뒤에 3일! #민감성피부 #세럼", array('art-serum'), 3.2, 176);
    $P['f8'] = bsns_seed_post('feed', 'lumi', '메이크업', '블러셔 하나로 끝내는 생기 메이크업', "바쁜 아침엔 블러셔를 볼·눈두덩·입술에 조금씩 나눠 바르면 톤이 맞춰져요. #블러셔 #데일리메이크업", array('photo-blusher', 'photo-makeup'), 3.8, 154);
    $P['f9'] = bsns_seed_post('feed', 'grace', '향수', '가을에 꺼내는 플로럴 향수', "여름엔 시트러스, 가을엔 파우더리한 플로럴. 손목보다 옷 안쪽에 뿌리면 은은하게 오래가요. #향수추천", array('art-perfume'), 4.5, 88);
    $P['f10'] = bsns_seed_post('feed', 'soyun', '바디', '건조한 계절 바디 보습 순서', "샤워 후 3분 안에! 물기 살짝 남았을 때 바디 오일 → 로션 순서로 바르면 촉촉함이 오래가요. #바디케어 #보습케어", array('art-cream'), 5.3, 101);
    $P['f11'] = bsns_seed_post('feed', 'hari', '이너뷰티', '물 2L 마시기 2주차 변화', "아침 공복에 한 잔, 식사 사이마다 한 잔씩.\n오후에 피부가 덜 당기는 느낌이에요. 기록·챌린지에서 같이 해요! #이너뷰티 #챌린지", array(), 6.1, 77);
    $P['f12'] = bsns_seed_post('feed', 'jiho', '스킨케어', '선크림 바르는 양, 생각보다 많더라고요', "검지 두 마디 분량이 얼굴 전체 기준이래요. 저는 그동안 반도 안 발랐네요… #선크림 #자외선차단", array('art-sunscreen'), 7.2, 133);
    $P['f13'] = bsns_seed_post('feed', 'minji', '네일', '네일 오래 유지하는 탑코트 팁', "탑코트를 손톱 끝 단면까지 감싸듯 발라 주면 들뜸이 확 줄어요. 이틀에 한 번 덧발라 주기! #셀프네일", array(), 8.4, 64);
    $P['f14'] = bsns_seed_post('feed', 'dawon', '헤어', '곱슬머리 아침 스타일링 5분 루틴', "젖은 상태에서 컬 크림 → 손으로 움켜쥐듯 말리기 → 찬바람 마무리. #헤어스타일링 #아침루틴", array(), 9.6, 59);

    /* 자유 소통(토론·투표) */
    $P['t1'] = bsns_seed_post('talk', 'lumi', '오늘의 토론', '여러분은 어떤 파우치를 더 자주 쓰나요?', "평소 가방에 넣는 파우치 크기를 골라 주세요. 이유도 댓글로 알려 주시면 좋아요!", array(), 0.7, 141);
    bsns_poll_save('talk', $P['t1'], '평소 가방에 넣는 파우치는?', array('필수품만 담는 미니 파우치', '수정 화장까지 챙기는 큰 파우치', '파우치 없이 다녀요'), date('Y-m-d', time() + 86400 * 10));
    $P['t2'] = bsns_seed_post('talk', 'hari', '피부 고민', '환절기마다 볼이 붉어져요, 다들 어떻게 하세요?', "찬바람 불면 볼이 화끈거리고 붉어져요. 진정에 도움 됐던 방법 공유해 주세요 🙏 #민감성피부", array(), 1.9, 98);
    $P['t3'] = bsns_seed_post('talk', 'soyun', '오늘의 토론', '스킨케어 단계, 많을수록 좋을까?', "저는 3단계로 줄이고 오히려 편해졌어요. 여러분은 몇 단계인가요? #루틴추천", array('art-routine'), 2.8, 167);
    bsns_poll_save('talk', $P['t3'], '저녁 스킨케어는 몇 단계?', array('3단계 이하', '4~6단계', '7단계 이상'), '');
    $P['t4'] = bsns_seed_post('talk', 'jiho', '일상 수다', '드럭스토어에 혼자 가 봤어요', "테스터를 손등에 발라 보는 것도 처음엔 어색했는데 재밌네요. 다음엔 선크림 비교해 보려고요!", array(), 4.2, 72);
    $P['t5'] = bsns_seed_post('talk', 'grace', '제품 이야기', '리필 제품 쓰시는 분?', "공병에 리필해서 쓰니 쓰레기가 확 줄었어요. 리필 잘 되는 제품 있으면 추천해 주세요.", array(), 5.6, 83);
    $P['t6'] = bsns_seed_post('talk', 'tester', '일상 수다', '[광고] 피부과 시술 특가 링크 공유', "지금 신청하면 반값! 링크로 상담 신청하세요 → (외부 링크)", array(), 0.3, 12);

    /* 질문·답변 */
    $P['q1'] = bsns_seed_post('qna', 'hari', '스킨케어', '수분 크림과 보습 크림, 언제 나눠 쓰세요?', "아침과 저녁에 다른 제형을 쓰면 어떤 점이 편했는지 궁금해요. 민감성 복합 피부예요.", array(), 1.2, 156);
    $P['q2'] = bsns_seed_post('qna', 'jiho', '스킨케어', '선크림 덧바르기, 메이크업 위에는 어떻게 하나요?', "오후에 선크림을 다시 바르고 싶은데 BB 크림 위라 고민이에요.", array(), 2.4, 132);
    $P['q3'] = bsns_seed_post('qna', 'minji', '메이크업', '쿨톤인데 웜톤 블러셔 써도 될까요?', "선물 받은 코랄 블러셔가 예쁜데 제가 쿨톤이라… 쓰는 요령이 있을까요?", array('photo-blusher'), 3.5, 118);
    $P['q4'] = bsns_seed_post('qna', 'dawon', '헤어', '샴푸 후 두피가 당기는데 이유가 뭘까요?', "지성 두피라 하루 두 번 감는데, 감고 나면 두피가 당겨요.", array(), 4.8, 91);
    $P['q5'] = bsns_seed_post('qna', 'tester', '기타', '피부 타입은 어떻게 알 수 있나요?', "세안 후 아무것도 안 바르고 기다려 보라는데, 몇 분 정도 기다리면 되나요?", array(), 0.5, 21);

    /* 추천 콘텐츠 */
    $P['p1'] = bsns_seed_post('pick', 'soyun', '루틴 공유', '건성 피부 저녁 루틴 4단계 추천', "클렌징 오일 → 약산성 폼 → 에센스 → 장벽 크림.\n자기 전 크림을 한 겹 더 바르는 '레이어링'이 핵심이에요. #루틴추천 #보습케어", array('art-routine', 'art-cream'), 1.1, 210);
    $P['p2'] = bsns_seed_post('pick', 'lumi', '제품 추천', '올해의 데일리 립, 함께 골라요', "후보 세 가지를 골라 봤어요. 가장 자주 쓰는 걸로 투표해 주세요! #립조합", array('photo-tints'), 2.2, 245);
    bsns_poll_save('pick', $P['p2'], '데일리 립으로 제일 손이 가는 것은?', array('로즈 틴트', '브릭 립스틱', '누드 립밤'), date('Y-m-d', time() + 86400 * 14));
    $P['p3'] = bsns_seed_post('pick', 'grace', '관리법', '손끝 마사지로 크림 흡수 돕기', "크림을 손바닥에 펴서 체온으로 데운 뒤 얼굴 바깥쪽으로 쓸어 올려요. 1분이면 충분해요. #안티에이징", array('photo-skincare-face'), 3.3, 129);
    $P['p4'] = bsns_seed_post('pick', 'dawon', '제품 추천', '두피 스케일러 vs 두피 브러시', "둘 다 써 봤는데 장단점이 달라요. 여러분은 어느 쪽인가요? #두피케어", array('art-hair'), 4.4, 104);
    bsns_poll_save('pick', $P['p4'], '두피 관리 도구, 무엇을 쓰나요?', array('스케일러', '두피 브러시', '둘 다 안 써요'), '');
    $P['p5'] = bsns_seed_post('pick', 'jiho', '관리법', '자외선 차단제 고르는 기준 3가지', "1) SPF보다 PA를 먼저 보기 2) 백탁·끈적임은 손등에 테스트 3) 다시 바르기 쉬운 제형인지 #선크림 #자외선차단", array('art-sunscreen'), 5.5, 117);

    /* 공지 */
    $admin = $config['cf_admin'];
    bsns_seed_post('notice', $admin, '', '뷰티루프 커뮤니티 이용 안내', "서로의 루틴과 취향을 존중해 주세요.\n광고·비방·개인정보 노출 글은 신고가 쌓이면 자동으로 가려지고, 운영자가 확인 후 삭제할 수 있어요.", array(), 9, 320);
    bsns_seed_post('notice', $admin, '', '11월 보습 챌린지가 시작됐어요!', "기록·챌린지 메뉴에서 「일주일 보습 루틴」에 참여하고 7일을 채워 보세요. 완주자 중 추첨으로 선물을 드려요.", array(), 2, 280);
    $say('글 ' . (count($P) + 2) . '개(피드·토론·질문·추천·공지)');

    /* 댓글·대댓글 */
    $c1 = bsns_seed_comment('feed', $P['f1'], 'hari', '크림을 얇게 두 번 바르는 게 저한테도 잘 맞았어요!', 0, 2);
    bsns_seed_comment('feed', $P['f1'], 'soyun', '맞아요, 한 번에 많이 바르면 밀리더라고요 😊', $c1, 3);
    bsns_seed_comment('feed', $P['f1'], 'jiho', '토너 손바닥으로 누르는 거 오늘 해 봐야겠네요', 0, 4);
    $c2 = bsns_seed_comment('feed', $P['f2'], 'minji', '이 조합 진짜 예뻐요. 틴트 색 이름 알 수 있을까요?', 0, 1);
    bsns_seed_comment('feed', $P['f2'], 'lumi', '로즈 계열 MLBB 톤이에요! 피부톤에 따라 살짝 달라 보여요', $c2, 2);
    bsns_seed_comment('feed', $P['f3'], 'soyun', '두드리는 습관 저도 들여야겠어요. 피부 너무 좋아 보여요!', 0, 3);
    bsns_seed_comment('feed', $P['f3'], 'hari', '덜 자극이 답, 완전 공감이에요', 0, 5);
    bsns_seed_comment('feed', $P['f4'], 'lumi', '버건디 찬성이요! 가을엔 역시', 0, 2);
    bsns_seed_comment('feed', $P['f5'], 'jiho', '지성 두피는 얼마나 바르면 될까요?', 0, 6);
    bsns_seed_comment('feed', $P['f6'], 'grace', '3단계로도 충분해요. 꾸준함이 제일 중요하더라고요', 0, 3);
    bsns_seed_comment('feed', $P['f7'], 'dawon', '귀 뒤 패치 테스트 꿀팁 감사해요', 0, 4);
    bsns_seed_comment('feed', $P['f12'], 'soyun', '저도 양이 부족했었네요… 오늘부터 두 마디!', 0, 2);
    $ct = bsns_seed_comment('talk', $P['t1'], 'minji', '저는 미니 파우치! 립이랑 쿠션만 넣어요', 0, 2);
    bsns_seed_comment('talk', $P['t1'], 'lumi', '저도 결국 미니로 정착했어요 ㅎㅎ', $ct, 3);
    bsns_seed_comment('talk', $P['t2'], 'grace', '미온수 세안하고 진정 크림을 냉장 보관해 쓰면 좋아요', 0, 3);
    bsns_seed_comment('talk', $P['t2'], 'soyun', '각질 제거는 잠깐 쉬어 보세요!', 0, 5);
    bsns_seed_comment('talk', $P['t3'], 'jiho', '저는 3단계 이하파입니다', 0, 2);
    // 질문 답변 + 채택
    $a1 = bsns_seed_comment('qna', $P['q1'], 'soyun', "저는 오전에 가벼운 젤 타입 수분 크림, 저녁엔 건조한 부분에만 보습 크림을 한 번 더 발라요. 민감성이면 저녁 크림은 향 없는 걸로!", 0, 2);
    bsns_seed_comment('qna', $P['q1'], 'grace', '계절에 따라 바꾸는 것도 방법이에요. 겨울엔 아침에도 보습 크림!', 0, 5);
    bsns_seed_comment('qna', $P['q1'], 'hari', '와 자세히 알려 주셔서 감사해요! 내일부터 바로 해 볼게요', $a1, 6);
    $a2 = bsns_seed_comment('qna', $P['q2'], 'lumi', '쿠션 퍼프에 선크림을 소량 묻혀 두드리거나, 선스틱·선쿠션을 쓰면 메이크업이 덜 무너져요.', 0, 3);
    bsns_seed_comment('qna', $P['q2'], 'minji', '선 스프레이도 편해요. 눈 감고 얼굴에서 20cm!', 0, 4);
    bsns_seed_comment('qna', $P['q3'], 'lumi', '코랄 위에 핑크를 아주 살짝 겹치면 쿨톤에도 잘 어울려요.', 0, 2);
    bsns_seed_comment('qna', $P['q4'], 'hari', '세정력이 너무 강한 샴푸일 수 있어요. 약산성 샴푸로 바꿔 보세요.', 0, 3);
    bsns_seed_comment('pick', $P['p1'], 'hari', '레이어링 꿀팁 감사합니다!', 0, 4);
    bsns_seed_comment('pick', $P['p2'], 'grace', '누드 립밤은 데일리로 최고죠', 0, 3);
    bsns_accept('hari', 'qna', $P['q1'], $a1);
    bsns_accept('jiho', 'qna', $P['q2'], $a2);
    $say('댓글·대댓글·답변 채택');

    /* 팔로우 · 좋아요 · 저장 · 투표 */
    $follows = array('soyun' => array('lumi', 'hari', 'grace'), 'lumi' => array('soyun', 'minji'), 'hari' => array('soyun', 'grace', 'lumi'),
        'dawon' => array('jiho', 'hari'), 'minji' => array('lumi'), 'grace' => array('soyun', 'hari'), 'jiho' => array('soyun', 'dawon', 'grace'), 'tester' => array('soyun'));
    foreach ($follows as $a => $list) foreach ($list as $b) if (!bsns_is_following($a, $b)) bsns_follow_toggle($a, $b);
    $ids = array_keys($follows);
    foreach ($P as $key => $wr) {
        $bo = array('f' => 'feed', 't' => 'talk', 'q' => 'qna', 'p' => 'pick')[$key[0]];
        $post = sql_fetch(" select mb_id from {$g5['write_prefix']}$bo where wr_id = '$wr' ");
        $n = $key === 't6' ? 0 : mt_rand(1, 6);
        $likers = $ids; shuffle($likers);
        foreach (array_slice($likers, 0, $n) as $mb) if ($mb !== $post['mb_id'] && $mb !== 'tester') bsns_like_toggle($mb, $bo, $wr);
    }
    foreach (array(array('soyun', 'feed', 'f2'), array('soyun', 'feed', 'f7'), array('soyun', 'pick', 'p1'), array('hari', 'feed', 'f1'), array('hari', 'pick', 'p3'), array('tester', 'feed', 'f1'), array('tester', 'qna', 'q1')) as $s) {
        bsns_save_toggle($s[0], $s[1], $P[$s[2]]);
    }
    foreach (array(array('t1', 'talk', array('minji' => 1, 'lumi' => 1, 'soyun' => 2, 'jiho' => 3, 'grace' => 2)), array('t3', 'talk', array('jiho' => 1, 'soyun' => 1, 'hari' => 2, 'lumi' => 2, 'grace' => 2, 'dawon' => 1)),
             array('p2', 'pick', array('grace' => 3, 'soyun' => 1, 'hari' => 1, 'minji' => 1, 'jiho' => 3)), array('p4', 'pick', array('jiho' => 2, 'hari' => 1, 'soyun' => 3))) as $v) {
        $poll = bsns_poll_get($v[1], $P[$v[0]]);
        foreach ($v[2] as $mb => $op) bsns_poll_vote($poll['po_id'], $mb, $op);
    }
    $say('팔로우·좋아요·저장·투표');

    /* 챌린지 · 기록 */
    $ch = sql_fetch(" select ch_id from {$g5['bsns_challenge_table']} order by ch_order, ch_id limit 1 ");
    $ch2 = sql_fetch(" select ch_id from {$g5['bsns_challenge_table']} order by ch_order, ch_id limit 1, 1 ");
    $join = function ($ch_id, $mb, $days_ago) use ($g5) {
        sql_query(" insert ignore into {$g5['bsns_challenge_join_table']} set ch_id = '$ch_id', mb_id = '$mb', cj_datetime = '" . bsns_seed_time($days_ago) . "' ");
    };
    $join($ch['ch_id'], 'hari', 5); $join($ch['ch_id'], 'soyun', 4); $join($ch['ch_id'], 'grace', 3); $join($ch2['ch_id'], 'jiho', 6);
    $jdir = G5_DATA_PATH . '/' . BSNS_DATA_DIR . '/journal/' . date('Ym');
    if (!is_dir($jdir)) { @mkdir($jdir, G5_DIR_PERMISSION, true); @chmod($jdir, G5_DIR_PERMISSION); }
    $journal = array(
        array('hari', 5, $ch['ch_id'], "첫날! 세안 후 3분 안에 보습 크림. 볼이 좀 붉은 편.", 'photo-skincare-products', 1),
        array('hari', 4, $ch['ch_id'], "어제보다 당김이 덜해요. 크림 두 번 레이어링.", '', 1),
        array('hari', 3, $ch['ch_id'], "물 2L 같이 시작. 저녁에 각질이 살짝 일어남.", '', 0),
        array('hari', 1, $ch['ch_id'], "5일차, 붉은 기가 많이 가라앉았어요!", 'photo-skincare-face', 1),
        array('soyun', 4, $ch['ch_id'], "아침 루틴 3단계로 줄이기 시작.", 'art-routine', 0),
        array('soyun', 2, $ch['ch_id'], "선크림 양 늘리기 — 검지 두 마디.", '', 0),
        array('soyun', 0, $ch['ch_id'], "오늘도 기록 완료 ✅", 'art-cream', 0),
        array('jiho', 6, $ch2['ch_id'], "선크림 습관 1일차", 'art-sunscreen', 0),
        array('jiho', 5, $ch2['ch_id'], "2일차 — 외출 전 잊지 않았다!", '', 0),
    );
    foreach ($journal as $j) {
        $photo = ''; $w = 0; $h = 0;
        if ($j[4] && is_file(BSNS_PATH . "/seed/img/{$j[4]}.jpg")) {
            $name = bin2hex(random_bytes(12)) . '.jpg';
            copy(BSNS_PATH . "/seed/img/{$j[4]}.jpg", "$jdir/$name");
            $sz = getimagesize("$jdir/$name"); $w = $sz[0]; $h = $sz[1];
            $photo = BSNS_DATA_DIR . '/journal/' . date('Ym') . '/' . $name;
        }
        $d = bsns_seed_time($j[1]);
        sql_query(" insert into {$g5['bsns_journal_table']} set mb_id = '{$j[0]}', jn_date = '" . substr($d, 0, 10) . "', ch_id = '{$j[2]}', jn_memo = '" . sql_real_escape_string($j[3]) . "',
                    jn_photo = '$photo', jn_photo_w = '$w', jn_photo_h = '$h', jn_public = '{$j[5]}', jn_datetime = '$d' ");
    }
    $say('챌린지 참여·기록 ' . count($journal) . '건');

    /* 배너 */
    $bdir = G5_DATA_PATH . '/' . BSNS_DATA_DIR . '/banner/' . date('Ym');
    if (!is_dir($bdir)) { @mkdir($bdir, G5_DIR_PERMISSION, true); @chmod($bdir, G5_DIR_PERMISSION); }
    $bn = function ($src, $pos, $title, $desc, $link, $bg, $order) use ($g5, $bdir) {
        $rel = '';
        if ($src && is_file(BSNS_PATH . "/seed/img/$src.jpg")) {
            $name = bin2hex(random_bytes(12)) . '.jpg';
            copy(BSNS_PATH . "/seed/img/$src.jpg", "$bdir/$name");
            $rel = BSNS_DATA_DIR . '/banner/' . date('Ym') . '/' . $name;
        }
        sql_query(" insert into {$g5['bsns_banner_table']} set bn_position = '$pos', bn_title = '" . sql_real_escape_string($title) . "', bn_desc = '" . sql_real_escape_string($desc) . "',
                    bn_image = '$rel', bn_link = '" . sql_real_escape_string($link) . "', bn_bg = '$bg', bn_order = '$order', bn_use = 1, bn_datetime = '" . G5_TIME_YMDHIS . "' ");
    };
    $bn('banner-challenge', 'rail', '11월 보습 챌린지', '7일 기록하고 선물 받아 가세요', '/sns/challenge.php?ch_id=' . $ch['ch_id'], '#391e40', 1);
    $bn('', 'feed_top', '첫 글을 올리면 100포인트!', '사진 한 장과 나의 루틴을 소개해 주세요', '/bbs/write.php?bo_table=feed', '#a32e5a', 1);
    $say('배너 2개');

    /* 신고(관리자 화면 확인용) */
    bsns_report('minji', 'talk', $P['t6'], 'spam', '외부 시술 광고 같아요');
    bsns_report('jiho', 'talk', $P['t6'], 'spam', '');
    $say('신고 2건(광고 글)');

    bsns_set_cfg('seeded', G5_TIME_YMDHIS);
    bsns_set_cfg('seed_password', bsns_seed_password()); // 관리자 화면에서 확인용(최고관리자만)
    $say('샘플 데이터 끝 — 시험 계정 비밀번호는 관리자 › 뷰티 SNS › SNS 설정에서 확인');
    return true;
}
