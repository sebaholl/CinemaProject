<?php
// Front page: hero, weekly programme, and news.
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Home';
$currentPage = 'home';

$pdo         = Database::getInstance()->getConnection();
$movieRepo   = new MovieRepository($pdo);
$showingRepo = new ShowingRepository($pdo);
$newsRepo    = new NewsRepository($pdo);

// Movie lookup for the hero and weekly programme.
$movieById = [];
foreach ($movieRepo->findAll() as $movie) {
    $movieById[$movie->getId()] = $movie;
}

// Prefer an admin-selected showing for today's hero.
$featuredToday = $showingRepo->findFeaturedForDate(gmdate('Y-m-d'));
$upcoming = $showingRepo->findUpcoming();
$heroShowing = $featuredToday[0] ?? $upcoming[0] ?? null;

$featuredMovie = $heroShowing !== null
    ? ($movieById[$heroShowing->getMovieId()] ?? null)
    : null;

if ($featuredMovie === null) {
    $featuredMovie = $movieRepo->findFeatured();
}
if ($featuredMovie === null) {
    $featuredMovie = $movieById ? reset($movieById) : null;
}

$featured = $featuredMovie
    ? [
        'title' => $featuredMovie->getTitle(),
        'duration' => $featuredMovie->getDurationMinutes(),
        'description' => $featuredMovie->getDescription(),
        'backdrop' => $featuredMovie->getBackdropImage(),
    ]
    : [
        'title' => SITE_NAME,
        'duration' => 0,
        'description' => '',
        'backdrop' => null,
    ];

// Today's showtime chips: only show screenings that have not started.
$nowTime = gmdate('H:i:s');
$todayShowings = [];

foreach ($showingRepo->findToday() as $showing) {
    if ($showing->getTime() > $nowTime) {
        $todayShowings[] = vm_showing_slot($showing);

        if (count($todayShowings) >= 6) {
            break;
        }
    }
}

// Poster row: movies with upcoming screenings, maximum six.
$nowShowing = array_map(
    'vm_movie_card',
    array_slice($movieRepo->findAllWithUpcomingShowings(), 0, 6)
);

// Programme matrix: SCHEDULE_DAYS days, shown SCHEDULE_VISIBLE_DAYS at a time (arrows page through).
$days     = week_days(SCHEDULE_DAYS);
$schedule = vm_week_schedule($showingRepo->findWeek(SCHEDULE_DAYS), $movieById, $days);
$scheduledMovieIds = array_column($schedule, 'id'); // movies that have a row below (poster cards link to them)

// Latest news.
$events = [];
foreach ($newsRepo->findLatest(3) as $index => $news) {
    $events[] = vm_news_card($news, $index === 0);
}

require __DIR__ . '/templates/layout/header.php';
require __DIR__ . '/templates/sections/hero.php';
?>

<?php
require __DIR__ . '/templates/sections/showtimes.php';
require __DIR__ . '/templates/sections/events.php';
require __DIR__ . '/templates/layout/footer.php';
