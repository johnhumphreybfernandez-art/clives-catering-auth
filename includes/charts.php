<?php
/**
 * Reusable Database-Driven Pie Chart Renderer (Zero External Dependencies)
 * CLIVES Catering Management System
 */

declare(strict_types=1);

require_once __DIR__ . '/security.php';

/**
 * Render an accessible, responsive CSS conic-gradient pie chart with legend.
 *
 * Each slice: ['label' => string, 'value' => float|int, 'color' => string, 'display' => ?string]
 */
function render_pie_chart(string $heading, array $slices, string $emptyMessage = 'No data available yet.'): void
{
    $total = 0.0;
    foreach ($slices as $slice) {
        $total += max(0.0, (float) ($slice['value'] ?? 0));
    }

    $gradientStops = [];
    $currentDeg = 0.0;

    if ($total > 0) {
        foreach ($slices as $slice) {
            $val = max(0.0, (float) ($slice['value'] ?? 0));
            if ($val <= 0) {
                continue;
            }
            $deg = ($val / $total) * 360.0;
            $nextDeg = $currentDeg + $deg;
            $color = $slice['color'] ?? '#702D3B';
            $gradientStops[] = sprintf('%s %.2fdeg %.2fdeg', $color, $currentDeg, $nextDeg);
            $currentDeg = $nextDeg;
        }
    }

    $pieBackground = !empty($gradientStops)
        ? 'conic-gradient(' . implode(', ', $gradientStops) . ')'
        : 'var(--clives-border)';
    ?>
    <section class="card">
      <h2 class="card-title"><?= e($heading) ?></h2>
      <?php if ($total <= 0): ?>
        <div class="pie-empty-state">
          <div class="pie-chart-circle pie-chart-circle--empty" aria-hidden="true"></div>
          <p class="auth-subtitle" style="margin:0;"><?= e($emptyMessage) ?></p>
        </div>
      <?php else: ?>
        <div class="pie-chart-wrap">
          <div
            class="pie-chart-circle"
            style="background: <?= e($pieBackground) ?>;"
            role="img"
            aria-label="<?= e($heading) ?>"
          ></div>
          <ul class="pie-legend">
            <?php foreach ($slices as $slice): ?>
              <?php
                $val = max(0.0, (float) ($slice['value'] ?? 0));
                $pct = $total > 0 ? round(($val / $total) * 100, 1) : 0.0;
                $display = $slice['display'] ?? (string) $val;
              ?>
              <li class="pie-legend-item">
                <span class="pie-swatch" style="background-color: <?= e($slice['color'] ?? '#702D3B') ?>;"></span>
                <span class="pie-legend-label"><?= e($slice['label']) ?></span>
                <span class="pie-legend-value"><?= e($display) ?> (<?= e((string) $pct) ?>%)</span>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
    </section>
    <?php
}
database/*.sql text eol=crlf
