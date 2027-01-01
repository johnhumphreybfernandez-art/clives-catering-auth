<?php
/**
 * CLIVES Catering – Company Information & Services Page
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/layout.php';

start_secure_session();
render_public_header('About & Services');
?>

<div class="wizard-container">
  <section class="card wizard-card">
    <div style="text-align:center; margin-bottom:1.5rem;">
      <img src="assets/img/clives-logo.png" alt="<?= e(APP_NAME) ?>" class="brand-logo" style="width:140px;">
      <span class="hero-kicker">Established <?= e(APP_FOUNDED_YEAR) ?> &bull; &ldquo;<?= e(APP_TAGLINE) ?>&rdquo;</span>
      <h1 class="hero-title" style="margin-top:0.35rem;">Clives Foods and Catering Services</h1>
      <p class="auth-subtitle">351 T. Sanchez St., Butuan City &bull; Contact No. 09486609696 / 09482296182</p>
    </div>

    <p style="text-align:center; max-width:640px; margin:0 auto 1.75rem auto; color:var(--clives-text);">
      Since 2002, CLIVES Catering has delivered creative, reliable, and memorable dining experiences for government functions, corporate gatherings, weddings, and private celebrations.
    </p>

    <div class="dashboard-grid" style="margin-bottom:1.75rem;">
      <div class="stat-card" style="box-shadow:none;">
        <div class="choice-card-title">Government &amp; Corporate</div>
        <p class="choice-card-desc" style="margin:0;">Full-service catering for BIR, PGO, PHO, DepEd, BJMP, and private agencies with VAT-registered documentation.</p>
      </div>
      <div class="stat-card" style="box-shadow:none;">
        <div class="choice-card-title">Private Celebrations</div>
        <p class="choice-card-desc" style="margin:0;">Tailored menus for weddings, birthdays, anniversaries, baptisms, and family reunions.</p>
      </div>
      <div class="stat-card" style="box-shadow:none;">
        <div class="choice-card-title">No Account Needed</div>
        <p class="choice-card-desc" style="margin:0;">Complete your catering request step by step in minutes—no sign-up or login required.</p>
      </div>
    </div>

    <div style="text-align:center;">
      <a href="index.php?step=1" class="btn btn-primary">Go to Booking Request &rarr;</a>
    </div>
  </section>
</div>

<?php render_public_footer(); ?>
