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
    $normalizedSlices = [];
    $total = 0.0;

    foreach ($slices as $slice) {
        if (!is_array($slice)) {
            continue;
        }

        $rawValue = $slice['value'] ?? 0;
        $value = is_numeric($rawValue) ? (float) $rawValue : 0.0;
        if (!is_finite($value) || $value < 0) {
            $value = 0.0;
        }

        $rawColorValue = $slice['color'] ?? null;
        $rawColor = is_scalar($rawColorValue) ? (string) $rawColorValue : '';
        $color = preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $rawColor)
            ? $rawColor
            : '#702D3B';

        $labelValue = $slice['label'] ?? null;
        $label = is_scalar($labelValue) ? (string) $labelValue : '';
        $displayValue = $slice['display'] ?? null;
        $display = is_scalar($displayValue) ? (string) $displayValue : (string) $value;
        $normalizedSlices[] = [
            'label' => $label,
            'value' => $value,
            'color' => $color,
            'display' => $display,
        ];
        $total += $value;
    }

    $gradientStops = [];
    $currentDeg = 0.0;

    if ($total > 0) {
        $lastPositiveIndex = -1;
        foreach ($normalizedSlices as $index => $slice) {
            if ($slice['value'] > 0) {
                $lastPositiveIndex = $index;
            }
        }

        foreach ($normalizedSlices as $index => $slice) {
            $value = $slice['value'];
            if ($value <= 0) {
                continue;
            }
            $deg = ($value / $total) * 360.0;
            $nextDeg = $currentDeg + $deg;
            if ($index === $lastPositiveIndex) {
                $nextDeg = 360.0;
            }
            $color = $slice['color'];
            $gradientStops[] = sprintf('%s %.2fdeg %.2fdeg', $color, $currentDeg, $nextDeg);
            $currentDeg = $nextDeg;
        }
    }

    $pieBackground = !empty($gradientStops)
        ? 'conic-gradient(' . implode(', ', $gradientStops) . ')'
        : 'var(--clives-border)';

    $ariaParts = [];
    foreach ($normalizedSlices as $slice) {
        $pct = $total > 0 ? round(($slice['value'] / $total) * 100, 1) : 0.0;
        $ariaParts[] = sprintf(
            '%s %s (%s%%)',
            $slice['label'],
            $slice['display'],
            (string) $pct
        );
    }
    $ariaLabel = $heading . ($ariaParts ? ': ' . implode('; ', $ariaParts) : '');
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
            aria-label="<?= e($ariaLabel) ?>"
          ></div>
          <ul class="pie-legend">
            <?php foreach ($normalizedSlices as $slice): ?>
              <?php
                $pct = $total > 0 ? round(($slice['value'] / $total) * 100, 1) : 0.0;
              ?>
              <li class="pie-legend-item">
                <span class="pie-swatch" style="background-color: <?= e($slice['color']) ?>;"></span>
                <span class="pie-legend-label"><?= e($slice['label']) ?></span>
                <span class="pie-legend-value"><?= e($slice['display']) ?> (<?= e((string) $pct) ?>%)</span>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
    </section>
    <?php
}