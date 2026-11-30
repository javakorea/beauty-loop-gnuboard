<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
?>
  </main>
  <aside class="rail" aria-label="커뮤니티 둘러보기">
    <?php bsns_render('rail'); ?>
  </aside>
</div>

<nav class="tabbar" aria-label="아래 메뉴">
  <a href="<?php echo G5_URL; ?>/"<?php echo $bl_page === 'home' ? ' aria-current="page"' : ''; ?>><i class="fa fa-home" aria-hidden="true"></i><span>홈</span></a>
  <a href="<?php echo BSNS_URL; ?>/discover.php"<?php echo in_array($bl_page, array('discover', 'talk', 'qna', 'pick', 'search'), true) ? ' aria-current="page"' : ''; ?>><i class="fa fa-compass" aria-hidden="true"></i><span>둘러보기</span></a>
  <button type="button" class="tab-compose" data-compose aria-label="새 글 작성"><i class="fa fa-plus" aria-hidden="true"></i></button>
  <a href="<?php echo BSNS_URL; ?>/noti.php"<?php echo $bl_page === 'noti' ? ' aria-current="page"' : ''; ?>><i class="fa fa-bell-o" aria-hidden="true"></i><span>알림</span><?php if (!empty($bl_unread)) { ?><b class="badge" data-noti-badge><?php echo $bl_unread; ?></b><?php } ?></a>
  <a href="<?php echo BSNS_URL; ?>/mypage.php"<?php echo in_array($bl_page, array('me', 'saved', 'journal', 'profile'), true) ? ' aria-current="page"' : ''; ?>><i class="fa fa-user-o" aria-hidden="true"></i><span>나</span></a>
</nav>

<dialog id="compose-dialog" class="sheet" aria-labelledby="compose-title">
  <div class="dialog-title"><h2 id="compose-title">어디에 글을 쓸까요?</h2><button type="button" data-close aria-label="닫기">×</button></div>
  <div class="compose-grid">
    <?php
    $bl_compose_desc = array('feed' => '사진과 함께 루틴·후기 공유', 'talk' => '주제별 토론, 투표 만들기', 'qna' => '궁금한 것 묻고 답변 채택', 'pick' => '제품·관리법 추천과 투표');
    $bl_compose_icon = array('feed' => 'fa-camera', 'talk' => 'fa-comments-o', 'qna' => 'fa-question-circle-o', 'pick' => 'fa-star-o');
    foreach (bsns_boards() as $bo => $b) { ?>
    <a href="<?php echo G5_BBS_URL; ?>/write.php?bo_table=<?php echo $bo; ?>">
      <i class="fa <?php echo isset($bl_compose_icon[$bo]) ? $bl_compose_icon[$bo] : 'fa-pencil'; ?>" aria-hidden="true"></i>
      <strong><?php echo get_text($b['bo_subject']); ?></strong>
      <small><?php echo isset($bl_compose_desc[$bo]) ? $bl_compose_desc[$bo] : ''; ?></small>
    </a>
    <?php } ?>
    <a href="<?php echo BSNS_URL; ?>/journal.php#journal-form"><i class="fa fa-calendar-check-o" aria-hidden="true"></i><strong>오늘의 기록</strong><small>날짜별 기록·사진 비교·챌린지</small></a>
  </div>
</dialog>

<dialog id="report-dialog" aria-labelledby="report-title">
  <form id="report-form" method="dialog">
    <div class="dialog-title"><h2 id="report-title">신고하기</h2><button type="button" data-close aria-label="닫기">×</button></div>
    <p class="muted">신고 내용은 운영자만 볼 수 있어요. 같은 글에 신고가 쌓이면 자동으로 가려져요.</p>
    <fieldset class="radio-list">
      <legend class="sound_only">신고 사유</legend>
      <?php foreach (bsns_report_reasons() as $k => $v) { ?>
      <label><input type="radio" name="reason" value="<?php echo $k; ?>" required> <?php echo $v; ?></label>
      <?php } ?>
    </fieldset>
    <label>자세한 내용(선택)<textarea name="memo" rows="3" maxlength="200"></textarea></label>
    <p class="form-error" role="alert"></p>
    <button class="primary" type="submit">신고 접수</button>
  </form>
</dialog>

<div class="toast" id="toast" role="status" aria-live="polite" hidden></div>
<?php
include_once(G5_THEME_PATH . '/tail.sub.php');
