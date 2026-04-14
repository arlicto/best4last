<?php

declare(strict_types=1);

require __DIR__ . '/../backend/auth.php';

$conn = require __DIR__ . '/../backend/db.php';

auth_start_session();
$isAdmin = auth_is_logged_in() && auth_user_role() === 'admin';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id < 1) {
    die('Missing or invalid movie id.');
}

$stmt = $conn->prepare('SELECT id, title, genre, release_year, director, synopsis, runtime_minutes, language, critic_consensus, visual_fidelity_score, poster_path, image_path FROM movies WHERE id = ?');
if (!$stmt) {
    die('Database error: ' . $conn->error);
}

$stmt->bind_param('i', $id);
if (!$stmt->execute()) {
    die('Database error: ' . $stmt->error);
}

$result = $stmt->get_result();
$movie = $result->fetch_assoc();
$stmt->close();

if (!$movie) {
    die('Movie not found.');
}

$reviewsStmt = $conn->prepare(
    'SELECT r.id, r.rating, r.comment, r.created_at, u.name, u.display_title '
    . 'FROM reviews r '
    . 'JOIN users u ON u.id = r.user_id '
    . 'WHERE r.movie_id = ? '
    . 'ORDER BY r.created_at DESC '
    . 'LIMIT 20'
);

$reviews = [];
if ($reviewsStmt) {
    $reviewsStmt->bind_param('i', $id);
    if ($reviewsStmt->execute()) {
        $reviewsResult = $reviewsStmt->get_result();
        while ($row = $reviewsResult->fetch_assoc()) {
            $reviews[] = $row;
        }
    }
    $reviewsStmt->close();
}

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function movie_image_src(array $movie): string
{
    $path = '';

    if (!empty($movie['poster_path'])) {
        $path = (string) $movie['poster_path'];
    } elseif (!empty($movie['image_path'])) {
        $path = (string) $movie['image_path'];
    }

    if ($path === '') {
        return '';
    }

    if (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    }

    if (str_starts_with($path, '/')) {
        return $path;
    }

    return '../' . $path;
}

$img = movie_image_src($movie);
$title = (string) ($movie['title'] ?? '');
$genre = (string) ($movie['genre'] ?? '');
$year = (string) ($movie['release_year'] ?? '');
$director = (string) ($movie['director'] ?? '');
$synopsis = (string) ($movie['synopsis'] ?? '');
$runtimeMinutes = isset($movie['runtime_minutes']) ? (int) $movie['runtime_minutes'] : 0;
$language = (string) ($movie['language'] ?? '');
$criticConsensus = (string) ($movie['critic_consensus'] ?? '');
$visualFidelityScore = $movie['visual_fidelity_score'] !== null ? (float) $movie['visual_fidelity_score'] : null;

if ($synopsis === '') {
    $synopsis = 'No synopsis available.';
}

if ($criticConsensus === '') {
    $criticConsensus = 'No critic consensus available.';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $initials = '';
    foreach ($parts as $part) {
        if ($part === '') {
            continue;
        }
        $initials .= strtoupper(substr($part, 0, 1));
        if (strlen($initials) >= 2) {
            break;
        }
    }
    return $initials !== '' ? $initials : 'U';
}

function format_runtime(int $minutes): string
{
    if ($minutes <= 0) {
        return '';
    }
    $h = intdiv($minutes, 60);
    $m = $minutes % 60;
    if ($h <= 0) {
        return $m . 'm';
    }
    if ($m === 0) {
        return $h . 'h';
    }
    return $h . 'h ' . $m . 'm';
}

function rating_stars(int $rating): array
{
    $rating = max(0, min(5, $rating));
    $filled = $rating;
    return [$filled, 5 - $filled];
}

?>
<!DOCTYPE html>

<html class="dark" lang="en"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>best4last | <?= h($title) ?></title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Epilogue:wght@700;800;900&amp;family=Manrope:wght@400;500;700&amp;family=Space_Grotesk:wght@400;500;700&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script id="tailwind-config">
      tailwind.config = {
        darkMode: "class",
        theme: {
          extend: {
            "colors": {
                    "on-primary": "#690000",
                    "inverse-on-surface": "#313030",
                    "on-secondary-container": "#ff9f91",
                    "on-tertiary-container": "#9ea9ff",
                    "on-surface": "#e5e2e1",
                    "background": "#131313",
                    "secondary-container": "#89241b",
                    "on-primary-fixed": "#410000",
                    "on-primary-container": "#ff907f",
                    "secondary-fixed-dim": "#ffb4a9",
                    "surface-container-highest": "#353534",
                    "on-secondary-fixed": "#410001",
                    "surface-variant": "#353534",
                    "surface-dim": "#131313",
                    "inverse-primary": "#b52619",
                    "on-secondary-fixed-variant": "#862219",
                    "primary": "#ffb4a8",
                    "tertiary-fixed-dim": "#bcc3ff",
                    "surface-container-high": "#2a2a2a",
                    "on-tertiary-fixed": "#000d60",
                    "secondary-fixed": "#ffdad5",
                    "surface": "#131313",
                    "on-error-container": "#ffdad6",
                    "on-tertiary": "#001a98",
                    "on-secondary": "#660805",
                    "surface-container": "#201f1f",
                    "secondary": "#ffb4a9",
                    "surface-tint": "#ffb4a8",
                    "outline-variant": "#5a403c",
                    "on-background": "#e5e2e1",
                    "tertiary-fixed": "#dfe0ff",
                    "primary-fixed-dim": "#ffb4a8",
                    "on-primary-fixed-variant": "#920703",
                    "primary-fixed": "#ffdad4",
                    "surface-container-lowest": "#0e0e0e",
                    "surface-bright": "#393939",
                    "inverse-surface": "#e5e2e1",
                    "on-surface-variant": "#e3beb8",
                    "on-tertiary-fixed-variant": "#0d2ccc",
                    "error-container": "#93000a",
                    "on-error": "#690005",
                    "error": "#ffb4ab",
                    "outline": "#aa8984",
                    "tertiary": "#bcc3ff",
                    "surface-container-low": "#1c1b1b",
                    "tertiary-container": "#0025c8",
                    "primary-container": "#8b0000"
            },
            "borderRadius": {
                    "DEFAULT": "0.125rem",
                    "lg": "0.25rem",
                    "xl": "0.5rem",
                    "full": "0.75rem"
            },
            "fontFamily": {
                    "headline": ["Epilogue"],
                    "body": ["Manrope"],
                    "label": ["Space Grotesk"]
            }
          },
        },
      }
    </script>
<style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 300, 'GRAD' 0, 'opsz' 24;
        }
        body {
            background-color: #131313;
            color: #e5e2e1;
            font-family: 'Manrope', sans-serif;
        }
        .vignette {
            background: radial-gradient(circle, #201f1f 0%, #131313 100%);
        }
    </style>
</head>
<body class="vignette min-h-screen">
<!-- Top Navigation -->
<nav class="bg-[#1c1b1b] flex justify-between items-center px-12 py-6 w-full max-w-none fixed top-0 z-50">
<a class="text-2xl font-black tracking-[0.1em] text-[#ffb4a8] dark:text-[#ffb4a8] font-['Epilogue'] uppercase" href="index.html">
            best4last
        </a>
<div class="hidden md:flex items-center gap-10 font-['Epilogue'] tracking-tighter font-bold uppercase text-xs">
<a class="text-[#e5e2e1] hover:text-[#ffb4a8] transition-colors duration-300" href="movies.php">ARCHIVE</a>
<a class="text-[#ffb4a8] border-b-2 border-[#8b0000] pb-1" href="index.html">CINEMA</a>
<a class="text-[#e5e2e1] hover:text-[#ffb4a8] transition-colors duration-300" href="reviews.php">REVIEWS</a>
<a class="text-[#e5e2e1] hover:text-[#ffb4a8] transition-colors duration-300" data-auth-admin href="admin.php" style="display:none">ADMIN</a>
</div>
<div class="flex items-center gap-4">
<a class="bg-[#8b0000] hover:bg-[#920703] transition-colors text-[#ffdad4] font-['Space_Grotesk'] text-[10px] tracking-[0.25em] font-bold uppercase px-4 py-2 rounded-md" data-auth-join href="register.php">JOIN</a>
<a class="bg-[#8b0000] hover:bg-[#920703] transition-colors text-[#ffdad4] font-['Space_Grotesk'] text-[10px] tracking-[0.25em] font-bold uppercase px-4 py-2 rounded-md" data-auth-logout href="../backend/auth.php?action=logout" style="display:none">LOG OUT</a>
<span class="font-label text-[10px] tracking-[0.25em] uppercase text-on-surface-variant" data-auth-name style="display:none"></span>
<a href="login.php" aria-label="Account"><span class="material-symbols-outlined text-[#e5e2e1] text-2xl hover:text-[#ffb4a8] transition-colors cursor-pointer" data-icon="account_circle">account_circle</span></a>
</div>
</nav>
<main class="pt-24">
<!-- Hero Section -->
<section class="relative h-[870px] w-full overflow-hidden">
<div class="absolute inset-0 bg-gradient-to-t from-[#131313] via-[#131313]/40 to-transparent z-10"></div>
<?php if ($img !== ''): ?>
<img alt="<?= h($title) ?>" class="w-full h-full object-cover grayscale opacity-60" src="<?= h($img) ?>"/>
<?php endif; ?>
<div class="absolute bottom-0 left-0 w-full px-12 pb-20 z-20 flex flex-col md:flex-row items-end gap-12">
<?php if ($img !== ''): ?>
<div class="hidden md:block w-72 h-108 flex-shrink-0 shadow-2xl border border-white/10 rounded-lg overflow-hidden translate-y-12">
<img alt="<?= h($title) ?> Poster" class="w-full h-full object-cover" src="<?= h($img) ?>"/>
</div>
<?php endif; ?>
<div class="flex-grow">
<h1 class="text-7xl md:text-9xl font-headline font-black uppercase tracking-tighter text-on-surface leading-none mb-6">
                        <?= h($title) ?>
</h1>
<div class="flex items-center gap-8 font-label text-sm tracking-[0.2em] text-on-surface-variant uppercase">
<span><?= h($director !== '' ? ('A FILM BY ' . $director) : 'A FILM') ?></span>
<div class="w-12 h-[1px] bg-primary"></div>
<span><?= h(($genre !== '' ? $genre : 'GENRE') . ' // ' . ($year !== '' ? $year : 'YEAR')) ?></span>
</div>
</div>
</div>
</section>
<section class="px-12 py-32 grid grid-cols-1 md:grid-cols-12 gap-20">
<div class="md:col-span-5 space-y-20">
<div class="space-y-12">
<div class="grid grid-cols-2 gap-y-10 border-l-2 border-primary-container pl-8">
<div>
<p class="font-label text-xs tracking-widest text-outline uppercase mb-2">Genre</p>
<p class="font-body text-xl text-on-surface"><?= h($genre !== '' ? $genre : '—') ?></p>
</div>
<div>
<p class="font-label text-xs tracking-widest text-outline uppercase mb-2">Year</p>
<p class="font-body text-xl text-on-surface"><?= h($year !== '' ? $year : '—') ?></p>
</div>
<div>
<p class="font-label text-xs tracking-widest text-outline uppercase mb-2">Runtime</p>
<p class="font-body text-xl text-on-surface"><?= h(format_runtime($runtimeMinutes) !== '' ? format_runtime($runtimeMinutes) : '—') ?></p>
</div>
<div>
<p class="font-label text-xs tracking-widest text-outline uppercase mb-2">Language</p>
<p class="font-body text-xl text-on-surface"><?= h($language !== '' ? $language : '—') ?></p>
</div>
</div>

<div class="bg-surface-container-low p-10 rounded-lg">
<h3 class="font-headline text-2xl uppercase tracking-widest mb-6">Critic Consensus</h3>
<p class="font-body text-lg leading-relaxed text-on-surface-variant italic">
<?= h($criticConsensus) ?>
</p>

<?php if ($visualFidelityScore !== null): ?>
<div class="mt-10">
<div class="flex justify-between items-end mb-3">
<span class="font-label text-xs tracking-widest uppercase">Visual Fidelity</span>
<span class="font-label text-lg text-primary"><?= h(number_format($visualFidelityScore, 1)) ?>/10</span>
</div>
<div class="h-1 w-full bg-surface-container-highest overflow-hidden">
<?php
    $vf = max(0.0, min(10.0, $visualFidelityScore));
    $vfWidth = (int) round(($vf / 10.0) * 100);
?>
<div class="h-full bg-primary" style="width: <?= h((string) $vfWidth) ?>%"></div>
</div>
</div>
<?php endif; ?>
</div>

<div class="bg-surface-container-low p-10 rounded-lg">
<h3 class="font-headline text-2xl uppercase tracking-widest mb-6">Synopsis</h3>
<p class="font-body text-lg leading-relaxed text-on-surface-variant italic">
<?= h($synopsis) ?>
</p>
</div>
</div>

<div class="flex flex-col gap-6">
<a class="bg-primary-container text-white py-6 px-12 rounded-md font-headline font-bold uppercase tracking-widest hover:bg-[#920703] transition-colors duration-300 text-center" href="reviews.php?movie_id=<?= h((string) $id) ?>">
                        ADD REVIEW
                    </a>
</div>
</div>

<div class="md:col-span-7 space-y-12">
<div class="flex justify-between items-end border-b border-surface-container-highest pb-6">
<h2 class="font-headline text-4xl uppercase tracking-tighter">Recent Dispatches</h2>
<span class="font-label text-xs text-outline uppercase tracking-widest"><?= h((string) count($reviews)) ?> Recent</span>
</div>

<div class="flex flex-col gap-12">
<?php if (empty($reviews)): ?>
<div class="bg-surface-container-low p-8 rounded-xl inner-glow">
<p class="font-body text-on-surface-variant">No reviews yet. Be the first to add one in the <a class="text-primary hover:underline" href="reviews.php?movie_id=<?= (int) $id ?>">review form</a>.</p>
</div>
<?php else: ?>
<?php foreach ($reviews as $review): ?>
<?php
    $rating = isset($review['rating']) ? (int) $review['rating'] : 0;
    $comment = isset($review['comment']) ? (string) $review['comment'] : '';
    $created = isset($review['created_at']) ? (string) $review['created_at'] : '';
    $author = isset($review['name']) ? (string) $review['name'] : '';
    $titleBadge = isset($review['display_title']) ? (string) $review['display_title'] : '';
    $reviewId = isset($review['id']) ? (int) $review['id'] : 0;
?>
<div class="bg-surface-container-low p-8 rounded-xl inner-glow">
<div class="flex flex-col md:flex-row md:items-start md:justify-between gap-6">
<div>
<div class="flex items-center gap-4 mb-2">
<span class="font-label text-xs tracking-widest uppercase text-primary">Rating: <?= (int) $rating ?>/5</span>
<span class="font-label text-xs tracking-widest uppercase text-on-surface-variant opacity-70"><?= h($created) ?></span>
</div>
<div class="flex items-center gap-3 mb-4">
<span class="font-headline text-xl uppercase tracking-tight"><?= h($author) ?></span>
<?php if ($titleBadge !== ''): ?>
<span class="font-label text-[10px] tracking-[0.2em] uppercase px-3 py-1 rounded bg-primary-container/20 text-primary">
<?= h($titleBadge) ?>
</span>
<?php endif; ?>
</div>
</div>
<?php if ($isAdmin && $reviewId > 0): ?>
<form action="../backend/reviews.php?action=delete" method="post">
<input name="review_id" type="hidden" value="<?= (int) $reviewId ?>"/>
<input name="movie_id" type="hidden" value="<?= (int) $id ?>"/>
<button class="bg-transparent border border-outline-variant text-on-surface px-6 py-3 rounded-lg hover:border-primary transition-all font-label text-xs tracking-widest uppercase" type="submit">Delete</button>
</form>
<?php endif; ?>
</div>
<p class="font-body text-on-surface-variant leading-relaxed"><?= h($comment !== '' ? $comment : '—') ?></p>
</div>
<?php endforeach; ?>
<?php endif; ?>
</div>
</div>
</section>
</main>
<footer class="bg-[#0e0e0e] flex flex-col items-center gap-8 w-full border-t border-[#353534]/10 py-16">
<a class="text-lg font-bold text-[#ffb4a8] font-headline uppercase tracking-widest" href="index.html">
            best4last
        </a>
<div class="flex gap-12 font-['Space_Grotesk'] text-xs tracking-widest uppercase">
<a class="text-[#353534] hover:text-[#ffb4a8] transition-opacity" href="#">PRIVACY</a>
<a class="text-[#353534] hover:text-[#ffb4a8] transition-opacity" href="#">TERMS</a>
<a class="text-[#353534] hover:text-[#ffb4a8] transition-opacity" href="movies.php">ARCHIVE</a>
<a class="text-[#353534] hover:text-[#ffb4a8] transition-opacity" href="#">CONTACT</a>
</div>
<div class="text-[#353534] text-[10px] font-label tracking-widest uppercase flex flex-col items-center gap-2">
<span>Done by Kushal and Adam</span>
<span> 2024 best4last. ALL RIGHTS RESERVED.</span>
</div>
</footer>
<script>
(() => {
  const joinEl = document.querySelector('[data-auth-join]');
  const logoutEl = document.querySelector('[data-auth-logout]');
  const nameEl = document.querySelector('[data-auth-name]');
  const adminEl = document.querySelector('[data-auth-admin]');
  if (!joinEl || !logoutEl) return;

  fetch('../backend/auth.php?action=me', { credentials: 'same-origin' })
    .then((r) => r.json())
    .then((data) => {
      if (!data || !data.logged_in) return;
      if (nameEl) {
        const name = String(data.name || '').trim();
        if (name) {
          nameEl.textContent = name;
          nameEl.style.display = '';
        }
      }
      if (adminEl) {
        const role = String(data.role || '').trim();
        if (role === 'admin') {
          adminEl.style.display = '';
        }
      }
      joinEl.style.display = 'none';
      logoutEl.style.display = '';
    })
    .catch(() => {});
})();
</script>
</body>
</html>
