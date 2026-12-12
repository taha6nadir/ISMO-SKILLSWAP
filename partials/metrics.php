<section class="metrics-grid" aria-label="Indicateurs">
    <?php foreach ($metrics as $metric): ?>
        <article class="metric">
            <div class="metric-icon"><?= icon($metric['icon']) ?></div>
            <div class="metric-label"><?= e($metric['label']) ?></div>
            <div class="metric-value"><?= e($metric['value']) ?></div>
            <?php if (isset($metric['note'])): ?>
                <div class="metric-note"><?= e($metric['note']) ?></div>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
