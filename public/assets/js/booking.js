/**
 * CLIVES Catering – Multi-Step Booking Wizard & Category Food Catalog UI
 */

(function () {
  'use strict';

  // 1. Classification card highlight (Step 2)
  var classRadios = document.querySelectorAll('input[name="client_classification"]');
  var choiceCards = document.querySelectorAll('.choice-card[data-classification]');

  function syncClassificationUI() {
    var selected = document.querySelector('input[name="client_classification"]:checked');
    var value = selected ? selected.value : '';
    choiceCards.forEach(function (card) {
      card.classList.toggle('is-selected', card.getAttribute('data-classification') === value);
    });
  }
  classRadios.forEach(function (radio) {
    radio.addEventListener('change', syncClassificationUI);
  });
  syncClassificationUI();

  // 2. "Other" Government Department Toggle (Step 3)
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

  // 3. "Other" Non-Government Event Type Toggle (Step 4)
  var eventTypeSelect = document.getElementById('event_type');
  var eventOtherWrap = document.getElementById('event-other-wrap');

  function syncEventOther() {
    if (!eventTypeSelect || !eventOtherWrap || eventTypeSelect.tagName !== 'SELECT') return;
    eventOtherWrap.classList.toggle('is-hidden', eventTypeSelect.value !== 'Other');
  }
  if (eventTypeSelect) {
    eventTypeSelect.addEventListener('change', syncEventOther);
    syncEventOther();
  }

  // 4. Category-Based Food Catalog Tabs (Step 5)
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
        if (show) {
          card.style.animation = 'none';
          void card.offsetWidth;
          card.style.animation = '';
        }
      });
    });
  });

  // 5. Food Dish Selection Counter, Package Limit Enforcement & Card Highlight (Step 5)
  var countEl = document.getElementById('selected-dish-count');
  var limitBar = document.getElementById('food-limit-bar');
  var limitWarning = document.getElementById('dish-limit-warning');
  var maxDishes = limitBar ? (parseInt(limitBar.getAttribute('data-max-dishes') || '0', 10) || 0) : 0;
  var dishCheckboxes = document.querySelectorAll('.food-checkbox');

  function syncDishSelection(changedCheckbox) {
    var count = 0;
    dishCheckboxes.forEach(function (cb) {
      if (cb.checked) count++;
    });

    if (maxDishes > 0 && count > maxDishes && changedCheckbox && changedCheckbox.checked) {
      changedCheckbox.checked = false;
      count--;
      if (limitWarning) {
        limitWarning.textContent = 'You have reached the maximum of ' + maxDishes + ' dishes for your selected package. Deselect a dish or add more viands in Step 4.';
        limitWarning.classList.remove('is-hidden');
      }
    } else if (limitWarning && count <= maxDishes) {
      limitWarning.classList.add('is-hidden');
    }

    dishCheckboxes.forEach(function (cb) {
      var card = cb.closest('.food-card');
      if (card) card.classList.toggle('is-selected', cb.checked);
      if (maxDishes > 0) {
        cb.disabled = !cb.checked && count >= maxDishes;
      }
    });

    if (countEl) {
      countEl.textContent = String(count);
    }
  }
  dishCheckboxes.forEach(function (cb) {
    cb.addEventListener('change', function () {
      syncDishSelection(cb);
    });
  });
  if (dishCheckboxes.length > 0) {
    syncDishSelection(null);
  }

  // 6. Package Selection & Live Price Computation (Step 4)
  var pkgRadios = document.querySelectorAll('input[name="package_id"]');
  var guestInput = document.getElementById('guest_count');
  var viandsInput = document.getElementById('additional_viands');
  var calcGuestsEl = document.getElementById('calc-guests');
  var calcBaseEl = document.getElementById('calc-base');
  var calcViandsEl = document.getElementById('calc-viands');
  var calcTotalEl = document.getElementById('calc-total');

  function formatPhp(amount) {
    return '\u20B1' + amount.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function syncPackagesAndPrice() {
    var selectedPrice = 0;
    pkgRadios.forEach(function (radio) {
      var card = radio.closest('.package-card');
      if (card) card.classList.toggle('is-selected', radio.checked);
      if (radio.checked) {
        selectedPrice = parseFloat(radio.getAttribute('data-price') || '0') || 0;
      }
    });

    if (viandsInput && calcBaseEl && calcViandsEl && calcTotalEl) {
      var guests = guestInput ? (parseInt(guestInput.value || '0', 10) || 0) : 0;
      var viandRate = parseFloat(viandsInput.getAttribute('data-viand-rate') || '0') || 0;
      var extraViands = Math.max(0, parseInt(viandsInput.value || '0', 10) || 0);

      var baseTotal = selectedPrice * guests;
      var viandsTotal = selectedPrice > 0 ? extraViands * viandRate * guests : 0;
      var grandTotal = baseTotal + viandsTotal;

      if (calcGuestsEl) calcGuestsEl.textContent = guests + ' PAX';
      calcBaseEl.textContent = formatPhp(baseTotal);
      calcViandsEl.textContent = formatPhp(viandsTotal);
      calcTotalEl.textContent = formatPhp(grandTotal);
    }
  }

  pkgRadios.forEach(function (radio) {
    radio.addEventListener('change', syncPackagesAndPrice);
  });
  if (guestInput) {
    guestInput.addEventListener('input', syncPackagesAndPrice);
  }
  if (viandsInput) {
    viandsInput.addEventListener('input', syncPackagesAndPrice);
  }
  if (pkgRadios.length > 0) {
    syncPackagesAndPrice();
  }

  // 7. Subtle Exit Animation on Wizard Step Transition
  var wizardCard = document.querySelector('.wizard-card');
  if (wizardCard) {
    document.querySelectorAll('.wizard-card form').forEach(function (form) {
      form.addEventListener('submit', function () {
        wizardCard.style.transition = 'opacity 150ms ease, transform 150ms ease';
        wizardCard.style.opacity = '0.65';
        wizardCard.style.transform = 'translateY(-4px)';
      });
    });
  }
})();
