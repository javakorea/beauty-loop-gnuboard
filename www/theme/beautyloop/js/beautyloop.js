/* 뷰티루프 테마 스크립트 — 화면 동작(좋아요·저장·팔로우·투표·채택·신고·공유·무한 스크롤 등)
 * 서버 쓰기 요청은 모두 POST + X-BSNS-Token(CSRF) 으로 sns/ajax/*.php 에 보낸다. */
(function () {
  'use strict';
  var tokenMeta = document.querySelector('meta[name="bsns-token"]');
  var TOKEN = tokenMeta ? tokenMeta.content : '';
  var BASE = (window.bsns_url || '/sns') + '/ajax/';
  var isMember = !!window.g5_is_member;
  var $ = function (sel, el) { return (el || document).querySelector(sel); };
  var $$ = function (sel, el) { return Array.prototype.slice.call((el || document).querySelectorAll(sel)); };
  var toastTimer;

  function toast(msg) {
    var t = $('#toast');
    if (!t) { alert(msg); return; }
    t.textContent = msg;
    t.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { t.hidden = true; }, 3200);
  }
  window.bsnsToast = toast;

  function goLogin() {
    location.href = (window.g5_bbs_url || '/bbs') + '/login.php?url=' + encodeURIComponent(location.pathname + location.search + location.hash);
  }

  function post(endpoint, data) {
    var fd = new FormData();
    Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });
    return fetch(BASE + endpoint, {
      method: 'POST', body: fd, credentials: 'same-origin',
      headers: { 'X-BSNS-Token': TOKEN, 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (res) {
      return res.json().catch(function () { return { ok: false, error: '서버 응답을 읽지 못했습니다.' }; }).then(function (json) {
        if (res.status === 401) { goLogin(); throw new Error('login'); }
        if (!json.ok) throw new Error(json.error || '처리하지 못했습니다.');
        return json;
      });
    });
  }
  window.bsnsPost = post;

  function target(btn) {
    var box = btn.closest('[data-bo]');
    return {
      bo: btn.dataset.bo || (box ? box.dataset.bo : ''),
      wr: btn.dataset.wr || (btn.closest('[data-wr]') ? btn.closest('[data-wr]').dataset.wr : '')
    };
  }
  function fail(e) { if (e && e.message !== 'login') toast(e.message); }
  function needLogin() { if (!isMember) { goLogin(); return true; } return false; }

  /* ---- 클릭 처리(이벤트 위임) ---- */
  document.addEventListener('click', function (ev) {
    var el = ev.target.closest('[data-compose],[data-close],[data-action]');
    if (!el) return;
    if ('compose' in el.dataset) {
      ev.preventDefault();
      if (needLogin()) return;
      var d = $('#compose-dialog');
      if (d && d.showModal) d.showModal();
      return;
    }
    if ('close' in el.dataset) { var dlg = el.closest('dialog'); if (dlg) dlg.close(); return; }
    var act = el.dataset.action;
    if (act === 'share') { ev.preventDefault(); share(el); return; }
    if (['like', 'save', 'follow', 'vote', 'accept', 'report', 'challenge'].indexOf(act) < 0) return;
    ev.preventDefault();
    if (needLogin()) return;
    var t = target(el);
    if (act === 'like') {
      el.disabled = true;
      post('like.php', { bo_table: t.bo, wr_id: t.wr }).then(function (r) {
        $$('[data-bo="' + t.bo + '"][data-wr="' + t.wr + '"] [data-action="like"]').forEach(function (b) {
          b.setAttribute('aria-pressed', r.liked ? 'true' : 'false');
          var i = $('i', b); if (i) i.className = 'fa ' + (r.liked ? 'fa-heart' : 'fa-heart-o');
          var c = $('[data-like-count]', b); if (c) c.textContent = r.count.toLocaleString();
        });
      }).catch(fail).then(function () { el.disabled = false; });
    } else if (act === 'save') {
      el.disabled = true;
      post('save.php', { bo_table: t.bo, wr_id: t.wr }).then(function (r) {
        el.setAttribute('aria-pressed', r.saved ? 'true' : 'false');
        var i = $('i', el); if (i) i.className = 'fa ' + (r.saved ? 'fa-bookmark' : 'fa-bookmark-o');
        var l = $('.label', el); if (l) l.textContent = r.saved ? ' 저장됨' : ' 저장';
        toast(r.saved ? '저장한 글에 담았어요.' : '저장을 취소했어요.');
      }).catch(fail).then(function () { el.disabled = false; });
    } else if (act === 'follow') {
      el.disabled = true;
      post('follow.php', { mb_id: el.dataset.mb }).then(function (r) {
        $$('[data-action="follow"][data-mb="' + el.dataset.mb + '"]').forEach(function (b) {
          b.setAttribute('aria-pressed', r.following ? 'true' : 'false');
          b.textContent = r.following ? '팔로잉' : '팔로우';
        });
        var fc = $('[data-follower-count="' + el.dataset.mb + '"]'); if (fc) fc.textContent = r.followers.toLocaleString();
        toast(r.following ? '팔로우했어요.' : '팔로우를 취소했어요.');
      }).catch(fail).then(function () { el.disabled = false; });
    } else if (act === 'vote') {
      var box = el.closest('[data-poll]');
      post('vote.php', { po_id: box.dataset.poll, op_no: el.dataset.op }).then(function (r) {
        box.outerHTML = r.html;
        toast('투표했어요.');
      }).catch(fail);
    } else if (act === 'accept') {
      if (!confirm('이 답변을 채택할까요? 채택은 바꿀 수 없어요.')) return;
      post('accept.php', { bo_table: t.bo, wr_id: t.wr, co_id: el.dataset.co }).then(function (r) {
        toast('답변을 채택했어요.' + (r.point ? ' 답변자에게 ' + r.point + '포인트가 지급됐어요.' : ''));
        setTimeout(function () { location.reload(); }, 900);
      }).catch(fail);
    } else if (act === 'report') {
      openReport(t.bo, el.dataset.co || t.wr);
    } else if (act === 'challenge') {
      var leave = el.dataset.mode === 'leave';
      if (leave && !confirm('챌린지 참여를 그만둘까요? 기록은 남아 있어요.')) return;
      post('challenge.php', { ch_id: el.dataset.ch, mode: leave ? 'leave' : 'join' }).then(function (r) {
        toast(r.joined ? '챌린지에 참여했어요. 오늘 기록부터 시작해 보세요!' : '참여를 그만뒀어요.');
        setTimeout(function () { location.reload(); }, 700);
      }).catch(fail);
    }
  });

  /* ---- 공유 ---- */
  function share(el) {
    var url = new URL(el.dataset.url || location.href, location.href).href;
    var title = el.dataset.title || document.title;
    if (navigator.share && matchMedia('(pointer:coarse)').matches) {
      navigator.share({ title: title, url: url }).catch(function () {});
      return;
    }
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(url).then(function () { toast('링크를 복사했어요. 원하는 곳에 붙여 넣어 공유하세요.'); },
        function () { window.prompt('링크를 복사하세요', url); });
    } else {
      window.prompt('링크를 복사하세요', url);
    }
  }

  /* ---- 신고 ---- */
  var reportTarget = null;
  function openReport(bo, wr) {
    var d = $('#report-dialog');
    if (!d) return;
    reportTarget = { bo: bo, wr: wr };
    var f = $('#report-form'); f.reset(); $('.form-error', f).textContent = '';
    d.showModal();
  }
  document.addEventListener('submit', function (ev) {
    if (ev.target.id !== 'report-form') return;
    ev.preventDefault();
    var f = ev.target;
    var reason = f.querySelector('input[name=reason]:checked');
    if (!reason) { $('.form-error', f).textContent = '신고 사유를 골라 주세요.'; return; }
    var btn = f.querySelector('button[type=submit]'); btn.disabled = true;
    post('report.php', { bo_table: reportTarget.bo, wr_id: reportTarget.wr, reason: reason.value, memo: f.memo.value })
      .then(function (r) {
        $('#report-dialog').close();
        toast(r.blinded ? '신고를 접수했어요. 신고가 쌓여 이 글은 가려졌어요.' : '신고를 접수했어요. 운영자가 확인할게요.');
      })
      .catch(function (e) { $('.form-error', f).textContent = e.message; })
      .then(function () { btn.disabled = false; });
  });

  /* 대화상자 바깥(배경)을 누르면 닫기 */
  $$('dialog').forEach(function (d) {
    d.addEventListener('click', function (e) { if (e.target === d) d.close(); });
  });

  /* ---- 사진 넘기기(여러 장) ---- */
  function bindMedia(root) {
    $$('[data-media]', root).forEach(function (m) {
      if (m.dataset.bound) return;
      m.dataset.bound = '1';
      var wrap = m.parentNode;
      var count = $('[data-media-count]', wrap), dots = $$('.media-dots i', wrap), n = m.children.length;
      if (n < 2) return;
      m.addEventListener('scroll', function () {
        var i = Math.round(m.scrollLeft / m.clientWidth);
        if (count) count.textContent = (i + 1) + '/' + n;
        dots.forEach(function (d, k) { d.classList.toggle('on', k === i); });
      }, { passive: true });
      m.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
          e.preventDefault();
          m.scrollBy({ left: (e.key === 'ArrowRight' ? 1 : -1) * m.clientWidth, behavior: 'smooth' });
        }
      });
    });
  }
  bindMedia(document);

  /* ---- 무한 스크롤 ---- */
  function bindMore(root) {
    $$('[data-feed-more]', root).forEach(function (more) {
      if (more.dataset.bound) return;
      more.dataset.bound = '1';
      var feed = more.previousElementSibling && more.previousElementSibling.matches('[data-feed]') ? more.previousElementSibling : $('[data-feed]');
      var busy = false;
      function load() {
        var url = more.dataset.feedMore;
        if (busy || !url) return;
        busy = true;
        $('.loading', more).hidden = false;
        $('a', more).hidden = true;
        fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
          .then(function (r) { return r.json(); })
          .then(function (r) {
            if (!r.ok) throw new Error(r.error || '불러오지 못했습니다.');
            var tmp = document.createElement('div'); tmp.innerHTML = r.html;
            var first = tmp.firstElementChild;
            // 이미 화면에 있는 글은 다시 붙이지 않는다(그사이 순위가 바뀌어도 중복 없이)
            Array.prototype.slice.call(tmp.children).forEach(function (el) {
              if (el.id && document.getElementById(el.id)) return;
              feed.appendChild(el);
            });
            bindMedia(feed);
            if (r.next) { more.dataset.feedMore = r.next; }
            else { more.remove(); io && io.disconnect(); }
            if (first && first.id) first.setAttribute('tabindex', '-1');
          })
          .catch(function (e) { toast(e.message); $('a', more).hidden = false; })
          .then(function () { busy = false; var l = $('.loading', more); if (l) l.hidden = true; });
      }
      $('a', more).addEventListener('click', function (e) { e.preventDefault(); load(); });
      var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (es) {
        if (es.some(function (x) { return x.isIntersecting; })) load();
      }, { rootMargin: '0px 0px 400px 0px' }) : null;
      if (io) io.observe(more);
    });
  }
  bindMore(document);

  /* ---- 사진 비교(전·후) ---- */
  $$('[data-compare]').forEach(function (box) {
    var r = $('input[type=range]', box);
    if (!r) return;
    var set = function () { box.style.setProperty('--pos', r.value + '%'); };
    r.addEventListener('input', set); set();
  });

  /* ---- 알림 수 갱신(1분마다, 화면이 보일 때만) ---- */
  if (isMember) {
    setInterval(function () {
      if (document.visibilityState !== 'visible') return;
      fetch(BASE + 'noti.php', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
        $$('[data-noti-badge]').forEach(function (b) { b.textContent = r.unread > 99 ? '99+' : r.unread; b.hidden = !r.unread; });
      }).catch(function () {});
    }, 60000);
  }

  /* ---- 글쓰기: 사진 여러 장 고르기 → 그누보드 첨부 칸(bf_file[n])에 나눠 담기 ---- */
  var picker = $('[data-image-picker]');
  if (picker && window.DataTransfer) {
    var slots = $$('input[type=file][data-slot]');
    var preview = $('[data-image-preview]');
    var maxBytes = parseInt(picker.dataset.max || '10485760', 10);
    picker.addEventListener('change', function () {
      var files = Array.prototype.slice.call(picker.files);
      var free = slots.filter(function (s) { return !s.files.length && !s.dataset.keep; });
      var skipped = 0;
      files.forEach(function (file) {
        if (!/^image\/(jpeg|png|webp|gif)$/.test(file.type)) { toast('사진(JPG·PNG·WebP·GIF)만 올릴 수 있어요: ' + file.name); skipped++; return; }
        if (file.size > maxBytes) { toast('사진 한 장은 ' + Math.round(maxBytes / 1048576) + 'MB 이하만 올릴 수 있어요: ' + file.name); skipped++; return; }
        var slot = free.shift();
        if (!slot) { skipped++; return; }
        var dt = new DataTransfer(); dt.items.add(file); slot.files = dt.files;
        addThumb(slot, file);
      });
      if (skipped && !free.length) toast('사진은 최대 ' + slots.length + '장까지 올릴 수 있어요.');
      picker.value = '';
    });
    function addThumb(slot, file) {
      var fig = document.createElement('figure');
      var img = document.createElement('img');
      img.src = URL.createObjectURL(file); img.alt = file.name;
      var del = document.createElement('button');
      del.type = 'button'; del.className = 'thumb-del'; del.setAttribute('aria-label', file.name + ' 빼기'); del.textContent = '×';
      del.addEventListener('click', function () { slot.value = ''; fig.remove(); URL.revokeObjectURL(img.src); });
      fig.appendChild(img); fig.appendChild(del);
      preview.appendChild(fig);
    }
  }
  /* 기존 사진 삭제 표시 */
  $$('[data-keep-del]').forEach(function (cb) {
    cb.addEventListener('change', function () {
      var slot = $('input[type=file][data-slot="' + cb.dataset.keepDel + '"]');
      if (slot) { if (cb.checked) delete slot.dataset.keep; else slot.dataset.keep = '1'; }
      cb.closest('figure').classList.toggle('removed', cb.checked);
    });
  });
  /* 투표 만들기 켜기·끄기, 항목 더하기 */
  var pollOn = $('[data-poll-toggle]');
  if (pollOn) {
    var pollBox = $('[data-poll-fields]');
    var hidden = $('input[name=bsns_poll_on]');
    var sync = function () { pollBox.hidden = !pollOn.checked; hidden.value = pollOn.checked ? '1' : '0'; };
    pollOn.addEventListener('change', sync); sync();
    var addBtn = $('[data-poll-add]');
    if (addBtn) addBtn.addEventListener('click', function () {
      var list = $('[data-poll-options]');
      if (list.children.length >= 6) { toast('항목은 6개까지예요.'); return; }
      var input = document.createElement('input');
      input.type = 'text'; input.name = 'bsns_poll_option[]'; input.maxLength = 60;
      input.placeholder = '항목 ' + (list.children.length + 1);
      list.appendChild(input); input.focus();
    });
  }
})();
