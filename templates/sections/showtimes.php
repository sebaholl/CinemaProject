<?php
// Showtime matrix: one row per movie, one column per day.
// Shows SCHEDULE_VISIBLE_DAYS columns at a time; the arrows on each row scroll to the next/previous dates.
// Needs: $days (SCHEDULE_DAYS days), $schedule (movies with a list of slots per day)
?>
<section class="w-full max-w-[1440px] mx-auto px-margin-mobile md:px-margin py-space-xl" id="showtimes-section">
    <div class="flex flex-col gap-space-lg">

        <div class="flex flex-col md:flex-row md:items-end justify-between gap-space-md pb-space-xs">
            <div class="space-y-space-xs">
                <h2 class="font-headline-lg text-headline-lg text-on-surface tracking-tight">This Week's Programme &amp;
                    Showtimes</h2>
            </div>

            <!-- Date pills (behaviour in assets/js/main.js) -->
            <div class="date-pills inline-flex p-1 bg-surface-container rounded-full overflow-x-auto max-w-full">
                <?php foreach (array_slice($days, 0, SCHEDULE_VISIBLE_DAYS, true) as $i => $day): ?>
                    <button type="button" data-day-pill="<?= (int) $i ?>"
                        class="px-space-md py-space-xs rounded-full font-body-regular text-caption-label whitespace-nowrap transition-colors hover:text-on-surface <?= $i === 0 ? 'bg-primary-container text-on-primary shadow-[0_0_16px_rgba(255,81,103,0.35)]' : 'text-on-surface-variant' ?>">
                        <?= e($day['pill']) ?>
                    </button>
                <?php endforeach; ?>
            </div>
            <select class="mobile-day-select" data-mobile-day-select aria-label="Choose programme day">
                <?php foreach ($days as $i => $day): ?>
                    <option value="<?= (int) $i ?>"><?= e($day['label']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div
            class="w-full bg-surface-container-low rounded-xl p-space-md md:p-space-lg flex flex-col gap-space-lg overflow-x-auto">
            <?php foreach ($schedule as $row => $movie): ?>
                <div id="movie-<?= (int) $movie['id'] ?>" data-movie-row
                    class="movie-row min-w-[960px] flex gap-space-md items-start <?= $row > 0 ? 'pt-space-md border-t border-surface-container-highest/30' : '' ?>">

                    <!-- Poster + title -->
                    <div class="showtime-movie w-32 flex-shrink-0 flex flex-col gap-space-xs">
                        <div class="showtime-poster aspect-[2/3] w-full rounded-lg overflow-hidden shadow-md bg-surface-container">
                            <img class="block w-full h-full object-cover" alt="Poster for <?= e($movie['title']) ?>"
                                src="<?= e($movie['poster']) ?>" width="600" height="900" loading="lazy" decoding="async">
                        </div>
                        <div class="showtime-copy flex flex-col gap-0.5">
                            <h3 class="font-headline-lg text-[15px] leading-tight text-on-surface font-bold tracking-tight">
                                <?= e($movie['title']) ?></h3>
                            <p class="font-caption-label text-[11px] text-on-surface-variant">Duration:
                                <?= e(format_duration($movie['duration'])) ?></p>
                        </div>
                    </div>

                    <!-- Previous dates (hidden until the row has been paged forward) -->
                    <div class="showtime-arrow self-stretch w-8 flex-shrink-0 flex items-center justify-center">
                        <button type="button" data-day-prev aria-label="Earlier dates" title="Earlier dates"
                            class="invisible w-8 h-8 rounded-full bg-surface-container-high hover:bg-primary-container hover:text-on-primary text-on-surface flex items-center justify-center transition-colors">
                            <span class="material-symbols-outlined text-[20px]">chevron_left</span>
                        </button>
                    </div>

                    <!-- Day columns: only SCHEDULE_VISIBLE_DAYS fit in the viewport, the rest scroll in -->
                    <div class="day-viewport flex-1 min-w-0" data-day-viewport>
                    <div class="day-track">
                        <?php foreach ($days as $i => $day): ?>
                            <div class="day-col <?= $i === 0 ? 'is-mobile-day ' : '' ?>flex flex-col gap-space-xs transition-opacity" data-day-col="<?= (int) $i ?>">
                                <!-- Date header repeated above every movie's showings, not just the first row -->
                                <div
                                    class="flex items-start justify-center pt-1 pb-space-sm border-b border-surface-container-highest/20 font-body-bold text-[11px] leading-tight text-on-surface">
                                    <?= e($day['label']) ?></div>
                                <div class="flex flex-col gap-space-xs">
                                    <?php if ($movie['days'][$i] === []): ?>
                                        <span class="mobile-empty-day text-on-surface-variant text-sm">No showtimes this day</span>
                                    <?php endif; ?>
                                    <?php foreach ($movie['days'][$i] as $slot): ?>
                                        <?php include __DIR__ . '/../partials/showtime_slot.php'; ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    </div>

                    <!-- More dates: arrow in the middle of the row's right end -->
                    <div class="showtime-arrow self-stretch w-8 flex-shrink-0 flex items-center justify-center">
                        <button type="button" data-day-next aria-label="Later dates" title="Later dates"
                            class="w-8 h-8 rounded-full bg-surface-container-high hover:bg-primary-container hover:text-on-primary text-on-surface flex items-center justify-center transition-colors">
                            <span class="material-symbols-outlined text-[20px]">chevron_right</span>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php include __DIR__ . '/../partials/availability_legend.php'; ?>
        </div>
    </div>
</section>
