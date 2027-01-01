/**
 * CLIVES Catering – Public Guest Booking & Category Food Catalog UI
 */

(function () {
  'use strict';

  // 1. Client Classification Toggle (Government vs Non-Government)
  var govSection = document.getElementById('gov-fields');
  var nonGovSection = document.getElementById('nongov-fields');
  var classRadios = document.querySelectorAll('input[name="client_classification"]');
  var choiceCards = document.querySelectorAll('.choice-card[data-classification]');

  function syncClassificationUI() {
    var selected = document.querySelector('input[name="client_classification"]:checked');
    var value = selected ? selected.value : '';

    choiceCards.forEach(function (card) {
      card.classList.toggle('is-selected', card.getAttribute('data-classification') === value);
    });

    if (govSection) {
      govSection.classList.toggle('is-hidden', value !== 'GOVERNMENT');
    }
    if (nonGovSection) {
      nonGovSection.classList.toggle('is-hidden', value !== 'NON_GOVERNMENT');
    }
  }

  classRadios.forEach(function (radio) {
    radio.addEventListener('change', syncClassificationUI);
  });
  syncClassificationUI();

  // 2. "Other" Government Department Toggle
  var govDeptSelect = document.getElementById('government_department');
  var govOtherWrap = document.getElementById('gov-other-wrap');

  function syncGovOther() {
    if (!govDeptSelect || !govOtherWrap) return;
    govOtherWrap.classList.toggle('is-hidden', govDeptSelect.value !== 'Other');
  }
  if (govDeptSelect) {
    govDeptSelect.addEventListener('change', syncGovOther);
    syncGovOther();
  }

  // 3. "Other" Non-Government Event Type Toggle
  var eventTypeSelect = document.getElementById('event_type');
  var eventOtherWrap = document.getElementById('event-other-wrap');

  function syncEventOther() {
    if (!eventTypeSelect || !eventOtherWrap) return;
    eventOtherWrap.classList.toggle('is-hidden', eventTypeSelect.value !== 'Other');
  }
  if (eventTypeSelect) {
    eventTypeSelect.addEventListener('change', syncEventOther);
    syncEventOther();
  }

  // 4. Category-Based Food Catalog Tabs (Jollibee-inspired)
  var categoryTabs = document.querySelectorAll('.category-tab[data-category]');
  var foodCards = document.querySelectorAll('.food-card[data-category-id]');

  categoryTabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      var targetCat = tab.getAttribute('data-category');
      categoryTabs.forEach(function (t) {
        t.classList.toggle('is-active', t === tab);
        t.setAttribute('aria-selected', t === tab ? 'true' : 'false');
      });

      foodCards.forEach(function (card) {
        var cardCat = card.getAttribute('data-category-id');
        var show = targetCat === 'all' || cardCat === targetCat;
        card.classList.toggle('is-hidden', !show);
      });
    });
  });

  // 5. Food Dish Selection Counter & Card Highlight
  var countEl = document.getElementById('selected-dish-count');
  var dishCheckboxes = document.querySelectorAll('.food-checkbox');
  var pkgRadios = document.querySelectorAll('input[name="package_id"]');
  var paxInput = document.getElementById('guest_count');

  function syncPaxMinimum() {
    if (!paxInput) return;
    var selectedPackage = document.querySelector('input[name="package_id"]:checked');
    var minGuests = selectedPackage ? parseInt(selectedPackage.getAttribute('data-min-guests'), 10) : 10;
    paxInput.min = String(minGuests > 0 ? minGuests : 10);
  }

  function syncPackages() {
    pkgRadios.forEach(function (radio) {
      var card = radio.closest('.package-card');
      if (card) {
        card.classList.toggle('is-selected', radio.checked);
      }
    });
  }

  function syncAutoPackage(count) {
    var targetName = '';
    if (count >= 7) {
      targetName = 'Grand Celebration';
    } else if (count >= 5) {
      targetName = 'Executive Banquet';
    } else if (count >= 3) {
      targetName = 'Classic Gathering';
    }

    pkgRadios.forEach(function (radio) {
      radio.checked = targetName !== '' && radio.getAttribute('data-package-name') === targetName;
    });
    syncPackages();
    syncPaxMinimum();
  }

  function syncDishSelection() {
    var count = 0;
    dishCheckboxes.forEach(function (cb) {
      var card = cb.closest('.food-card');
      if (cb.checked) {
        count++;
      }
      if (card) {
        card.classList.toggle('is-selected', cb.checked);
      }
    });
    if (countEl) {
      countEl.textContent = String(count);
    }
    syncAutoPackage(count);
  }

  dishCheckboxes.forEach(function (cb) {
    cb.addEventListener('change', syncDishSelection);
  });
  syncDishSelection();

  // 6. Package Card Highlight
  pkgRadios.forEach(function (radio) {
    radio.addEventListener('change', function () {
      syncPackages();
      syncPaxMinimum();
    });
  });
  syncPackages();
  syncPaxMinimum();
})();
