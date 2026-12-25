/* ОЛИМП — интерактивность интерфейса (без внешних библиотек). */
(function () {
  'use strict';

  /* --- Мобильное меню --- */
  var sidebar = document.getElementById('sidebar');
  document.querySelectorAll('[data-menu-toggle]').forEach(function (el) {
    el.addEventListener('click', function () {
      if (!sidebar) return;
      sidebar.classList.toggle('is-open');
      document.querySelectorAll('.sidebar-backdrop').forEach(function (b) {
        b.classList.toggle('is-open', sidebar.classList.contains('is-open'));
      });
    });
  });

  /* --- Автоскрытие сообщений --- */
  document.querySelectorAll('[data-alert]').forEach(function (alert) {
    var closeBtn = alert.querySelector('[data-alert-close]');
    if (closeBtn) {
      closeBtn.addEventListener('click', function () { alert.remove(); });
    }
    if (!alert.classList.contains('alert--error')) {
      setTimeout(function () {
        alert.style.transition = 'opacity .4s, transform .4s';
        alert.style.opacity = '0';
        alert.style.transform = 'translateY(-6px)';
        setTimeout(function () { alert.remove(); }, 420);
      }, 6000);
    }
  });

  /* --- Подтверждение действий --- */
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      if (!window.confirm(el.getAttribute('data-confirm'))) {
        e.preventDefault();
      }
    });
  });

  /* --- Подсветка выбранной карточки (радио-списки) --- */
  function refreshPicks(scope) {
    (scope || document).querySelectorAll('.pick input[type="radio"]').forEach(function (radio) {
      var pick = radio.closest('.pick');
      if (pick) pick.classList.toggle('is-selected', radio.checked);
    });
  }
  document.querySelectorAll('.pick-list').forEach(function (list) {
    list.addEventListener('change', function () {
      refreshPicks(list);
      recalc();
      document.dispatchEvent(new CustomEvent('booking:change'));
    });
  });
  refreshPicks(document);

  /* --- Живой расчёт стоимости договора --- */
  var checkinEl = document.getElementById('checkin');
  var checkoutEl = document.getElementById('checkout');

  function money(n) {
    return n.toLocaleString('ru-RU', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ₽';
  }

  function recalc() {
    var nightsOut = document.getElementById('out-nights');
    var baseOut = document.getElementById('out-base');
    var discOut = document.getElementById('out-discount');
    var totalOut = document.getElementById('out-total');
    if (!nightsOut) return;

    var room = document.querySelector('input[name="room_id"]:checked');
    var client = document.querySelector('input[name="client_id"]:checked');
    var price = room ? parseFloat(room.getAttribute('data-price') || '0') : 0;
    var card = client ? client.getAttribute('data-card') : 'нет';
    var pctMap = { 'нет': 0, 'обычная': 1, 'золотая': 3, 'платиновая': 5 };
    var pct = pctMap[card] || 0;

    var nights = 0;
    if (checkinEl && checkoutEl && checkinEl.value && checkoutEl.value) {
      var d1 = new Date(checkinEl.value);
      var d2 = new Date(checkoutEl.value);
      nights = Math.round((d2 - d1) / 86400000);
      if (nights < 0) nights = 0;
    }

    var base = nights * price;
    var total = base * (1 - pct / 100);

    nightsOut.textContent = nights > 0 ? String(nights) : '—';
    baseOut.textContent = base > 0 ? money(base) : '—';
    discOut.textContent = base > 0 ? (pct > 0 ? '−' + pct + '% (' + money(base - total) + ')' : '0% (нет карты)') : '—';
    totalOut.textContent = total > 0 ? money(total) : '—';

    var hint = document.getElementById('totals-hint');
    if (hint) {
      hint.textContent = nights > 0 && price > 0
        ? nights + ' ' + plural(nights, 'сутки', 'суток', 'суток') + ' × ' + money(price)
        : 'Выберите номер и укажите даты пребывания';
    }
  }

  function plural(n, one, few, many) {
    var m100 = n % 100, m10 = n % 10;
    if (m100 >= 11 && m100 <= 14) return many;
    if (m10 === 1) return one;
    if (m10 >= 2 && m10 <= 4) return few;
    return many;
  }

  [checkinEl, checkoutEl].forEach(function (el) {
    if (el) el.addEventListener('change', function () {
      if (checkinEl && checkoutEl && checkinEl.value) {
        checkoutEl.min = checkinEl.value;
        if (checkoutEl.value && checkoutEl.value <= checkinEl.value) {
          var next = new Date(checkinEl.value);
          next.setDate(next.getDate() + 1);
          checkoutEl.value = next.toISOString().slice(0, 10);
        }
      }
      recalc();
    });
  });
  recalc();
  document.addEventListener('booking:change', recalc);

  /* --- Фильтрация номеров на клиенте (мгновенная реакция интерфейса) --- */
  var roomFilter = document.getElementById('room-filter-form');
  if (roomFilter) {
    roomFilter.addEventListener('input', function () {
      var cat = (document.getElementById('f-category') || {}).value || '';
      var num = ((document.getElementById('f-number') || {}).value || '').toLowerCase();
      var seats = (document.getElementById('f-seats') || {}).value || '';
      var maxPrice = parseFloat((document.getElementById('f-price') || {}).value || '0') || Infinity;
      var visible = 0;
      document.querySelectorAll('#room-picks .pick').forEach(function (pick) {
        var ok =
          (!cat || pick.getAttribute('data-category') === cat) &&
          (!num || (pick.getAttribute('data-number') || '').toLowerCase().indexOf(num) !== -1) &&
          (!seats || parseInt(pick.getAttribute('data-seats') || '0', 10) >= parseInt(seats, 10)) &&
          parseFloat(pick.getAttribute('data-price') || '0') <= maxPrice;
        pick.classList.toggle('hidden', !ok);
        if (ok) visible++;
      });
      var empty = document.getElementById('room-picks-empty');
      if (empty) empty.classList.toggle('hidden', visible > 0);
    });
  }
})();
