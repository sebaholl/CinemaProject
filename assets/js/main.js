// Showtimes section (front page): date pills + the paging arrows on every movie row.
(function () {
    var pills = document.querySelectorAll('[data-day-pill]');
    var columns = document.querySelectorAll('[data-day-col]');
    var rows = document.querySelectorAll('[data-movie-row]');
    var mobileMedia = window.matchMedia('(max-width: 767px)');
    var daySelect = document.querySelector('[data-mobile-day-select]');

    var activeClasses = ['bg-primary-container', 'text-on-primary', 'shadow-[0_0_16px_rgba(255,81,103,0.35)]'];
    var idleClasses = ['text-on-surface-variant'];

    // --- Arrows: each row scrolls its own day columns, one page (7 days) at a time ---
    function setupRow(row) {
        var viewport = row.querySelector('[data-day-viewport]');
        var prev = row.querySelector('[data-day-prev]');
        var next = row.querySelector('[data-day-next]');
        if (!viewport || !prev || !next) return;

        function update() {
            var atStart = viewport.scrollLeft <= 1;
            var atEnd = viewport.scrollLeft + viewport.clientWidth >= viewport.scrollWidth - 1;
            prev.classList.toggle('invisible', atStart); // invisible keeps the layout from jumping
            next.classList.toggle('invisible', atEnd);
        }
        function page(direction) {
            // One page = the visible width plus the gap between columns (0.25rem).
            var gap = parseFloat(getComputedStyle(viewport.firstElementChild).columnGap) || 0;
            viewport.scrollBy({ left: direction * (viewport.clientWidth + gap), behavior: 'smooth' });
        }

        prev.addEventListener('click', function () { page(-1); });
        next.addEventListener('click', function () { page(1); });
        viewport.addEventListener('scroll', update, { passive: true });
        window.addEventListener('resize', update);
        update();
    }
    rows.forEach(setupRow);

    // --- Date pills: click a date to highlight that day's column (and jump back to week 1); click it again to undo ---
    if (!pills.length) return;

    // Which day the user has picked. null = normal view (first pill styled, no columns dimmed).
    var selectedDay = null;

    function selectDay(day) {
        selectedDay = day;
        if (daySelect) daySelect.value = day === null ? '0' : day;
        var firstPill = pills[0].dataset.dayPill;
        pills.forEach(function (pill) {
            // In the normal view (day === null) the first pill looks active, like on page load.
            var isActive = pill.dataset.dayPill === (day === null ? firstPill : day);
            activeClasses.forEach(function (c) { pill.classList.toggle(c, isActive); });
            idleClasses.forEach(function (c) { pill.classList.toggle(c, !isActive); });
        });
        columns.forEach(function (col) {
            col.classList.toggle('is-mobile-day', col.dataset.dayCol === (day === null ? firstPill : day));
            col.classList.toggle('opacity-40', !mobileMedia.matches && day !== null && col.dataset.dayCol !== day);
        });
        document.querySelectorAll('[data-day-viewport]').forEach(function (v) {
            v.scrollTo({ left: 0, behavior: 'smooth' });
        });
    }

    pills.forEach(function (pill) {
        pill.addEventListener('click', function () {
            // Clicking the selected pill again un-selects it and returns to the normal view.
            selectDay(!mobileMedia.matches && selectedDay === pill.dataset.dayPill ? null : pill.dataset.dayPill);
        });
    });
    if (daySelect) {
        daySelect.addEventListener('change', function () { selectDay(daySelect.value); });
    }
    selectDay(mobileMedia.matches ? '0' : null);
    mobileMedia.addEventListener('change', function () {
        selectDay(mobileMedia.matches ? (selectedDay ?? '0') : null);
    });
})();
