<?php
// One poster card. Needs: $movie (array), $isActive (bool)
// Optional: $cardHref (string) - when set, the card is a link (front page uses it to scroll to the showtimes).
$cardHref = $cardHref ?? null;
$posterClasses = $isActive
    ? 'bg-surface-container'
    : 'bg-surface-container hover:scale-105 transition-all duration-300';
?>
<<?= $cardHref ? 'a href="' . e($cardHref) . '"' : 'div' ?> class="group flex flex-col gap-space-xs cursor-pointer">
    <div class="aspect-[2/3] w-full rounded-lg overflow-hidden relative shadow-lg <?= $posterClasses ?>">
        <img class="w-full h-full object-cover" alt="Poster for <?= e($movie['title']) ?>" src="<?= e($movie['poster']) ?>" width="600" height="900" loading="lazy" decoding="async">
    </div>
    <div class="flex flex-col">
        <h2 class="font-body-bold text-caption-label text-on-surface truncate group-hover:text-primary transition-colors"><?= e($movie['title']) ?></h2>
        <span class="font-caption-label text-[11px] text-on-surface-variant"><?= e($movie['genre']) ?> • <?= e(format_duration($movie['duration'])) ?></span>
    </div>
</<?= $cardHref ? 'a' : 'div' ?>>
