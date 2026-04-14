<?php

declare(strict_types=1);

$conn = require __DIR__ . '/../backend/db.php';

$q = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$qLike = '%' . $q . '%';

$perPage = 3;
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1) {
    $page = 1;
}
$offset = ($page - 1) * $perPage;

$countSql = "SELECT COUNT(*) AS total FROM movies WHERE ((poster_path IS NOT NULL AND poster_path <> '') OR (image_path IS NOT NULL AND image_path <> ''))";

if ($q !== '') {
    $countSql .= " AND (title LIKE ? OR genre LIKE ? OR director LIKE ?)";
    $countStmt = $conn->prepare($countSql);
    if (!$countStmt) {
        die('Error counting movies: ' . $conn->error);
    }
    $countStmt->bind_param('sss', $qLike, $qLike, $qLike);
    if (!$countStmt->execute()) {
        die('Error counting movies: ' . $countStmt->error);
    }
    $countResult = $countStmt->get_result();
    $row = $countResult ? $countResult->fetch_assoc() : null;
    $total = $row ? (int) ($row['total'] ?? 0) : 0;
    $countStmt->close();
} else {
    $countResult = $conn->query($countSql);
    if (!$countResult) {
        die('Error counting movies: ' . $conn->error);
    }
    $total = (int) $countResult->fetch_assoc()['total'];
}

$totalPages = (int) ceil($total / $perPage);
if ($totalPages < 1) {
    $totalPages = 1;
}
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

$sql = "
SELECT
  m.id,
  m.title,
  m.genre,
  m.release_year,
  m.director,
  m.synopsis,
  m.poster_path,
  m.image_path,
  AVG(r.rating) AS avg_rating,
  COUNT(r.id) AS review_count
FROM movies m
LEFT JOIN reviews r ON r.movie_id = m.id
WHERE ((m.poster_path IS NOT NULL AND m.poster_path <> '') OR (m.image_path IS NOT NULL AND m.image_path <> ''))
";

if ($q !== '') {
    $sql .= " AND (m.title LIKE ? OR m.genre LIKE ? OR m.director LIKE ?)";
}

$sql .= "
GROUP BY m.id
ORDER BY m.release_year DESC, m.id DESC
LIMIT ? OFFSET ?
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die('Error preparing query: ' . $conn->error);
}

if ($q !== '') {
    $stmt->bind_param('sssii', $qLike, $qLike, $qLike, $perPage, $offset);
} else {
    $stmt->bind_param('ii', $perPage, $offset);
}
if (!$stmt->execute()) {
    die('Error fetching movies: ' . $stmt->error);
}
$result = $stmt->get_result();

$movies = [];
while ($row = $result->fetch_assoc()) {
    $movies[] = $row;
}

$stmt->close();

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

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>
<!DOCTYPE html>

<html class="dark" lang="en"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<link href="https://fonts.googleapis.com/css2?family=Epilogue:wght@700;800;900&amp;family=Manrope:wght@400;500;600&amp;family=Space_Grotesk:wght@400;700&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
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
                  "label": ["Space_Grotesk"]
          }
        },
      },
    }
  </script>
<style>
    .material-symbols-outlined {
      font-variation-settings: 'FILL' 0, 'wght' 300, 'GRAD' 0, 'opsz' 24;
    }
    .custom-scrollbar::-webkit-scrollbar {
      width: 4px;
    }
    .custom-scrollbar::-webkit-scrollbar-track {
      background: #0e0e0e;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb {
      background: #353534;
    }
    .inner-glow {
      box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.05);
    }
  </style>
</head>
<body class="bg-background text-on-surface font-body selection:bg-primary-container selection:text-on-primary-container">
<!-- TOP APP BAR -->
<nav class="bg-[#1c1b1b] grid grid-cols-3 items-center px-12 py-6 w-full max-w-none fixed top-0 z-50">
<a class="text-2xl font-black tracking-[0.1em] text-[#ffb4a8] dark:text-[#ffb4a8] font-['Epilogue'] uppercase" href="index.html">
      best4last
    </a>
<div class="hidden md:flex items-center justify-center gap-10 font-['Epilogue'] tracking-tighter font-bold uppercase text-xs">
<a class="text-[#ffb4a8] border-b-2 border-[#8b0000] pb-1" href="movies.php">ARCHIVE</a>
<a class="text-[#e5e2e1] hover:text-[#ffb4a8] transition-colors duration-300" href="index.html">CINEMA</a>
<a class="text-[#e5e2e1] hover:text-[#ffb4a8] transition-colors duration-300" href="reviews.php">REVIEWS</a>
<a class="text-[#e5e2e1] hover:text-[#ffb4a8] transition-colors duration-300" data-auth-admin href="admin.php" style="display:none">ADMIN</a>
</div>
<div class="flex items-center justify-end gap-6">
<form action="movies.php" class="w-64 shrink-0" method="get">
<div class="bg-surface-container-lowest flex items-center px-4 py-2 rounded-lg border-l-2 border-primary w-full">
<span class="material-symbols-outlined text-on-surface-variant scale-75">search</span>
<input class="bg-transparent border-none focus:ring-0 text-xs font-label tracking-widest text-on-surface ml-2 placeholder:text-outline-variant uppercase w-full min-w-0" name="q" placeholder="FIND A FILM..." type="text" value="<?= h($q) ?>"/>
</div>
</form>
<span class="font-label text-[10px] tracking-[0.25em] uppercase text-on-surface-variant" data-auth-name style="display:none"></span>
<a class="bg-[#8b0000] hover:bg-[#920703] transition-colors text-[#ffdad4] font-['Space_Grotesk'] text-[10px] tracking-[0.25em] font-bold uppercase px-4 py-2 rounded-md" data-auth-join href="register.php">JOIN</a>
<a class="bg-[#8b0000] hover:bg-[#920703] transition-colors text-[#ffdad4] font-['Space_Grotesk'] text-[10px] tracking-[0.25em] font-bold uppercase px-4 py-2 rounded-md" data-auth-logout href="../backend/auth.php?action=logout" style="display:none">LOG OUT</a>
<a href="login.php" aria-label="Account"><span class="material-symbols-outlined text-[#e5e2e1] text-2xl cursor-pointer hover:text-[#ffb4a8] transition-colors">account_circle</span></a>
</div>
</nav>
<main class="pt-24 min-h-screen">
<!-- HERO SECTION / HEADER -->
<section class="px-12 pt-20 pb-12">
<div class="flex flex-col md:flex-row md:items-end justify-between gap-8">
<div>
<span class="font-label text-primary tracking-[0.4em] uppercase text-xs mb-4 block">Archive Directory</span>
<h1 class="font-headline text-7xl font-black tracking-tighter uppercase leading-none">The Vault</h1>
</div>
</div>
</section>
<!-- ARCHIVE GRID -->
<section class="px-12 pb-20">
<div class="flex flex-col gap-12">
<?php foreach ($movies as $movie): ?>
<?php
    $img = movie_image_src($movie);
    $genre = $movie['genre'] ?: '—';
    $director = $movie['director'] ?: '—';
    $year = $movie['release_year'] ?: '—';
    $synopsis = $movie['synopsis'] ?: 'No synopsis available.';

    $avg = $movie['avg_rating'] !== null ? (float) $movie['avg_rating'] : 0.0;
    $reviewCount = (int) $movie['review_count'];
    $ratingText = $reviewCount > 0 ? number_format($avg, 1) . '/5' : '—';
    $barWidth = $reviewCount > 0 ? max(0, min(100, (int) round(($avg / 5) * 100))) : 0;
?>
<div class="group flex flex-col lg:flex-row gap-8 items-start bg-surface-container-low p-6 lg:p-0 rounded-xl overflow-hidden transition-all duration-500 hover:bg-surface-container transition-all">
<div class="w-full lg:w-2/5 aspect-[16/9] overflow-hidden rounded-lg lg:rounded-none lg:rounded-l-lg inner-glow">
<?php if ($img !== ''): ?>
<img class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105 filter grayscale group-hover:grayscale-0" src="<?= h($img) ?>"/>
<?php endif; ?>
</div>
<div class="flex-1 flex flex-col justify-between py-6 lg:pr-12">
<div class="flex justify-between items-start">
<div>
<div class="flex items-center gap-4 mb-2">
<span class="font-label text-xs text-primary tracking-widest"><?= h($genre) ?></span>
<span class="font-label text-xs text-on-surface-variant tracking-widest uppercase">Director: <?= h($director) ?></span>
</div>
<h2 class="font-headline text-4xl font-bold tracking-tight uppercase group-hover:text-primary transition-colors"><?= h($movie['title']) ?></h2>
</div>
<div class="text-right">
<div class="font-label text-xs text-on-surface-variant tracking-widest uppercase mb-1">Year</div>
<div class="font-headline text-xl"><?= h((string) $year) ?></div>
</div>
</div>
<p class="text-on-surface-variant font-body max-w-2xl my-6 leading-relaxed opacity-80 group-hover:opacity-100 transition-opacity">
<?= h($synopsis) ?>
</p>
<div class="flex items-center justify-between mt-auto">
<div class="flex items-center gap-8">
<div>
<div class="font-label text-[10px] text-on-surface-variant tracking-[0.2em] uppercase mb-2">Rating</div>
<div class="flex items-center gap-2">
<div class="w-32 h-1 bg-surface-container-highest rounded-full overflow-hidden">
<div class="h-full bg-primary" style="width: <?= (int) $barWidth ?>%"></div>
</div>
<span class="font-label text-xs text-on-surface"><?= h($ratingText) ?></span>
</div>
</div>
</div>
<a class="bg-primary-container text-on-primary-container px-8 py-3 rounded-md font-label text-xs tracking-[0.2em] font-bold transition-all hover:bg-on-primary-fixed-variant uppercase" href="movie_details.php?id=<?= (int) $movie['id'] ?>">REVIEWS</a>
</div>
</div>
</div>
<?php endforeach; ?>
</div>
</section>
<!-- PAGINATION -->
<section class="flex justify-center pb-32">
<div class="flex items-center gap-6 font-label text-xs tracking-widest uppercase">
<?php if ($page > 1): ?>
<a class="group flex items-center gap-3 bg-transparent border border-outline-variant text-on-surface px-8 py-3 rounded-lg hover:border-primary transition-all" href="?page=<?= (int) ($page - 1) ?><?= $q !== '' ? '&amp;q=' . rawurlencode($q) : '' ?>">
<span class="material-symbols-outlined text-primary">chevron_left</span>
PREVIOUS
</a>
<?php else: ?>
<span class="flex items-center gap-3 bg-transparent border border-outline-variant/40 text-on-surface-variant px-8 py-3 rounded-lg opacity-50 cursor-not-allowed">
<span class="material-symbols-outlined">chevron_left</span>
PREVIOUS
</span>
<?php endif; ?>

<span class="text-on-surface-variant">PAGE <?= (int) $page ?> / <?= (int) $totalPages ?></span>

<?php if ($page < $totalPages): ?>
<a class="group flex items-center gap-3 bg-transparent border border-outline-variant text-on-surface px-8 py-3 rounded-lg hover:border-primary transition-all" href="?page=<?= (int) ($page + 1) ?><?= $q !== '' ? '&amp;q=' . rawurlencode($q) : '' ?>">
NEXT
<span class="material-symbols-outlined text-primary">chevron_right</span>
</a>
<?php else: ?>
<span class="flex items-center gap-3 bg-transparent border border-outline-variant/40 text-on-surface-variant px-8 py-3 rounded-lg opacity-50 cursor-not-allowed">
NEXT
<span class="material-symbols-outlined">chevron_right</span>
</span>
<?php endif; ?>
</div>
</section>
</main>
<!-- FOOTER -->
<footer class="bg-[#0e0e0e] dark:bg-[#0e0e0e] flex flex-col items-center gap-8 w-full border-t border-[#353534]/10 py-16">
<a class="text-lg font-bold text-[#ffb4a8] font-headline tracking-[0.2em] uppercase" href="index.html">best4last</a>
<div class="font-label text-xs tracking-widest text-[#e5e2e1] opacity-70">Done by Kushal and Adam</div>
<div class="flex gap-12">
<a class="font-label text-xs tracking-widest uppercase text-[#353534] hover:text-[#ffb4a8] transition-opacity opacity-80 hover:opacity-100" href="#">PRIVACY</a>
<a class="font-label text-xs tracking-widest uppercase text-[#353534] hover:text-[#ffb4a8] transition-opacity opacity-80 hover:opacity-100" href="#">TERMS</a>
<a class="font-label text-xs tracking-widest uppercase text-[#ffb4a8] transition-opacity opacity-80 hover:opacity-100" href="movies.php">ARCHIVE</a>
<a class="font-label text-xs tracking-widest uppercase text-[#353534] hover:text-[#ffb4a8] transition-opacity opacity-80 hover:opacity-100" href="#">CONTACT</a>
</div>
<div class="text-[10px] font-label text-[#353534] tracking-[0.3em]">
      &copy; 2024 best4last. ALL RIGHTS RESERVED.
    </div>
</footer>
<script>
(() => {
  const nameEl = document.querySelector('[data-auth-name]');
  const joinEl = document.querySelector('[data-auth-join]');
  const logoutEl = document.querySelector('[data-auth-logout]');
  const adminEl = document.querySelector('[data-auth-admin]');
  if (!nameEl) return;

  fetch('../backend/auth.php?action=me', { credentials: 'same-origin' })
    .then((r) => r.json())
    .then((data) => {
      if (!data || !data.logged_in) return;
      const name = String(data.name || '').trim();
      if (!name) return;
      nameEl.textContent = name;
      nameEl.style.display = '';
      if (joinEl) joinEl.style.display = 'none';
      if (logoutEl) logoutEl.style.display = '';
      if (adminEl) {
        const role = String(data.role || '').trim();
        if (role === 'admin') {
          adminEl.style.display = '';
        }
      }
    })
    .catch(() => {});
})();
</script>
</body>
</html>
