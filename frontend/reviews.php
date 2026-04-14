<?php

declare(strict_types=1);

require __DIR__ . '/../backend/auth.php';

$conn = require __DIR__ . '/../backend/db.php';

$selectedMovieId = isset($_GET['movie_id']) ? (int) $_GET['movie_id'] : 0;

auth_start_session();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!auth_is_logged_in()) {
        auth_flash_set('error', 'Please log in to add a review.');
        header('Location: login.php');
        exit;
    }

    $movieId = isset($_POST['movie_id']) ? (int) $_POST['movie_id'] : 0;
    $rating = isset($_POST['rating']) ? (int) $_POST['rating'] : 0;
    $comment = isset($_POST['comment']) ? trim((string) $_POST['comment']) : '';

    $selectedMovieId = $movieId;

    if ($movieId < 1) {
        auth_flash_set('error', 'Please select a movie.');
        header('Location: reviews.php');
        exit;
    }

    if ($rating < 1 || $rating > 5) {
        auth_flash_set('error', 'Please select a rating between 1 and 5.');
        header('Location: reviews.php?movie_id=' . $movieId);
        exit;
    }

    $userId = auth_user_id();
    if ($userId < 1) {
        auth_flash_set('error', 'Please log in to add a review.');
        header('Location: login.php');
        exit;
    }

    $stmt = $conn->prepare('INSERT INTO reviews (user_id, movie_id, rating, comment) VALUES (?, ?, ?, ?)');
    if (!$stmt) {
        die('Database error: ' . $conn->error);
    }

    $stmt->bind_param('iiis', $userId, $movieId, $rating, $comment);
    if (!$stmt->execute()) {
        die('Database error: ' . $stmt->error);
    }
    $stmt->close();

    header('Location: movie_details.php?id=' . $movieId);
    exit;
}

$movies = [];
$result = $conn->query('SELECT id, title, release_year FROM movies ORDER BY title ASC');
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $movies[] = $row;
    }
    $result->free();
}

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$error = auth_flash_get('error');

?>
<!DOCTYPE html>

<html class="dark" lang="en"><head>


<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>best4last | Add Review</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Epilogue:wght@700;800;900&amp;family=Manrope:wght@400;500;600&amp;family=Space+Grotesk:wght@300;400;700&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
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
          }
        }
    </script>
<style>
        body {
            background-color: #131313;
            color: #e5e2e1;
            font-family: 'Manrope', sans-serif;
        }
        select.no-native-arrow {
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
            background-image: none;
        }
        .vignette-overlay {
            background: radial-gradient(circle, transparent 20%, rgba(0,0,0,0.8) 100%);
            pointer-events: none;
        }
    </style>
</head>
<body class="bg-surface selection:bg-primary-container selection:text-primary min-h-screen flex flex-col">
<!-- TopNavBar -->
<nav class="bg-[#1c1b1b] flex justify-between items-center px-12 py-6 w-full max-w-none fixed top-0 z-50">
<a class="text-2xl font-black tracking-[0.1em] text-[#ffb4a8] dark:text-[#ffb4a8] font-['Epilogue'] uppercase" href="index.html">
      best4last
    </a>
<div class="hidden md:flex items-center gap-10 font-['Epilogue'] tracking-tighter font-bold uppercase text-xs">
<a class="text-[#e5e2e1] hover:text-[#ffb4a8] transition-colors duration-300" href="movies.php">ARCHIVE</a>
<a class="text-[#e5e2e1] hover:text-[#ffb4a8] transition-colors duration-300" href="index.html">CINEMA</a>
<a class="text-[#ffb4a8] border-b-2 border-[#8b0000] pb-1" href="reviews.php">REVIEWS</a>
<a class="text-[#e5e2e1] hover:text-[#ffb4a8] transition-colors duration-300" data-auth-admin href="admin.php" style="display:none">ADMIN</a>
</div>
<div class="flex items-center gap-4">
<a class="bg-[#8b0000] hover:bg-[#920703] transition-colors text-[#ffdad4] font-['Space_Grotesk'] text-[10px] tracking-[0.25em] font-bold uppercase px-4 py-2 rounded-md" data-auth-join href="register.php">JOIN</a>
<a class="bg-[#8b0000] hover:bg-[#920703] transition-colors text-[#ffdad4] font-['Space_Grotesk'] text-[10px] tracking-[0.25em] font-bold uppercase px-4 py-2 rounded-md" data-auth-logout href="../backend/auth.php?action=logout" style="display:none">LOG OUT</a>
<span class="font-label text-[10px] tracking-[0.25em] uppercase text-on-surface-variant" data-auth-name style="display:none"></span>
<a href="login.php" aria-label="Account"><span class="material-symbols-outlined text-[#e5e2e1] text-2xl cursor-pointer hover:text-[#ffb4a8] transition-colors">account_circle</span></a>
</div>
</nav>
<main class="pt-24 flex-grow flex flex-col items-center justify-center relative px-6 py-20 overflow-hidden">
<!-- Background Atmosphere -->
<div class="absolute inset-0 z-0 opacity-20 vignette-overlay">
<div class="absolute inset-0 bg-[url('https://images.unsplash.com/photo-1485846234645-a62644f84728?q=80&amp;w=2059&amp;auto=format&amp;fit=crop')] bg-cover bg-center grayscale mix-blend-overlay" data-alt="extreme wide shot of an empty classic cinema theater with velvet seats and atmospheric smoke in the spotlight"></div>
</div>
<!-- Form Card Container -->
<div class="z-10 w-full max-w-2xl">
<div class="mb-12 text-center">
<h1 class="font-headline text-5xl font-extrabold tracking-tighter text-on-surface uppercase mb-4">CRITICAL ANALYSIS</h1>
<p class="font-label text-sm tracking-[0.2em] text-primary uppercase">Contribute to the archives</p>
</div>
<div class="bg-surface-container-low p-10 md:p-16 border-l-4 border-primary-container shadow-2xl relative overflow-hidden group">
<form action="reviews.php" class="space-y-10 relative z-10" method="post">
<?php if ($error !== ''): ?>
<div class="rounded border border-primary/30 bg-primary-container/10 px-4 py-3 text-sm text-primary font-body">
<?= h($error) ?>
</div>
<?php endif; ?>
<!-- Dropdown: Select Movie -->
<div class="flex flex-col gap-3">
<label class="font-label text-xs tracking-widest text-on-surface-variant uppercase">SELECT MOVIE</label>
<div class="relative group/input">
<select class="w-full bg-surface-container-lowest border-none text-on-surface py-5 px-6 appearance-none focus:ring-0 transition-all focus:border-l-4 focus:border-primary-container font-body text-lg no-native-arrow" name="movie_id">
<option disabled="" <?= $selectedMovieId < 1 ? 'selected' : '' ?> value="">CHOOSE A TITLE...</option>
<?php foreach ($movies as $m): ?>
<?php
    $movieId = (int) ($m['id'] ?? 0);
    $movieTitle = (string) ($m['title'] ?? '');
    $movieYear = isset($m['release_year']) ? (int) $m['release_year'] : 0;
    $label = $movieTitle;
    if ($movieYear > 0) {
        $label .= ' (' . $movieYear . ')';
    }
?>
<option <?= $selectedMovieId === $movieId ? 'selected' : '' ?> value="<?= h((string) $movieId) ?>"><?= h($label) ?></option>
<?php endforeach; ?>
</select>
<span class="material-symbols-outlined absolute right-6 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant">expand_more</span>
</div>
</div>
<!-- Segmented Control: Rating -->
<div class="flex flex-col gap-4">
<label class="font-label text-xs tracking-widest text-on-surface-variant uppercase">YOUR RATING (1-5)</label>
<input name="rating" type="hidden" value=""/>
<div class="grid grid-cols-5 gap-px bg-outline-variant/20 rounded-lg overflow-hidden border border-outline-variant/10">
<button class="rating-btn bg-surface-container-highest py-6 text-xl font-label text-on-surface hover:bg-primary-container hover:text-on-primary-container transition-colors" data-rating="1" type="button">1</button>
<button class="rating-btn bg-surface-container-highest py-6 text-xl font-label text-on-surface hover:bg-primary-container hover:text-on-primary-container transition-colors" data-rating="2" type="button">2</button>
<button class="rating-btn bg-surface-container-highest py-6 text-xl font-label text-on-surface hover:bg-primary-container hover:text-on-primary-container transition-colors" data-rating="3" type="button">3</button>
<button class="rating-btn bg-surface-container-highest py-6 text-xl font-label text-on-surface hover:bg-primary-container hover:text-on-primary-container transition-colors border-r border-primary-container/20" data-rating="4" type="button">4</button>
<button class="rating-btn bg-surface-container-highest py-6 text-xl font-label text-on-surface hover:bg-primary-container hover:text-on-primary-container transition-colors" data-rating="5" type="button">5</button>
</div>
</div>
<!-- Textarea: Review -->
<div class="flex flex-col gap-3">
<label class="font-label text-xs tracking-widest text-on-surface-variant uppercase">YOUR REVIEW</label>
<textarea class="w-full bg-surface-container-lowest border-none text-on-surface py-6 px-6 focus:ring-0 transition-all focus:border-l-4 focus:border-primary-container font-body leading-relaxed resize-none" name="comment" placeholder="Articulate your cinematic perspective..." rows="6"></textarea>
</div>
<!-- Submit Button -->
<div class="pt-6">
<button class="w-full bg-primary-container text-on-primary-fixed py-6 font-headline font-black text-xl tracking-[0.15em] uppercase hover:bg-[#920703] transition-all duration-300 flex justify-center items-center gap-3 active:scale-[0.98]" type="submit">
                            SUBMIT REVIEW
                            <span class="material-symbols-outlined text-2xl">send</span>
</button>
</div>
</form>
<!-- Aesthetic Overlay Element -->
<div class="absolute -right-16 -bottom-16 w-64 h-64 border-t border-l border-primary/5 rounded-full pointer-events-none"></div>
</div>
<!-- Metadata/Asymmetric Footer for the card -->
<div class="mt-8 flex justify-between items-center px-4">
<div class="font-label text-[10px] tracking-widest text-[#353534] uppercase">EST. ARCHIVE 2024</div>
<div class="font-label text-[10px] tracking-widest text-[#353534] uppercase flex items-center gap-2">
<span class="w-2 h-2 rounded-full bg-primary-container animate-pulse"></span>
                    LIVE SUBMISSION GATEWAY
                </div>
</div>
</div>
</main>
<!-- Footer -->
<footer class="bg-[#0e0e0e] w-full py-16 border-t border-outline-variant/10 mt-auto">
<div class="max-w-6xl mx-auto flex flex-col items-center gap-8 px-6">
<a class="text-[#ffb4a8] font-headline text-lg tracking-[0.2em] uppercase" href="index.html">best4last</a>
<div class="flex gap-10 font-label text-xs tracking-widest uppercase text-[#353534]">
<a class="hover:text-[#ffb4a8] transition-opacity" href="#">PRIVACY</a>
<a class="hover:text-[#ffb4a8] transition-opacity" href="#">TERMS</a>
<a class="hover:text-[#ffb4a8] transition-opacity" href="movies.php">ARCHIVE</a>
<a class="hover:text-[#ffb4a8] transition-opacity" href="#">CONTACT</a>
</div>
<div class="font-label text-[10px] tracking-[0.25em] uppercase text-[#353534] opacity-70 text-center">
Done by Kushal and Adam<br/>
&copy; 2024 best4last. ALL RIGHTS RESERVED.
</div>
        Done by Kushal and Adam
    </div>
</div>
</footer>
<script>
    (() => {
        const form = document.querySelector('form');
        if (!form) {
            return;
        }
        const ratingInput = form.querySelector('input[name="rating"]');
        const buttons = Array.from(form.querySelectorAll('.rating-btn'));

        const setSelected = (value) => {
            if (ratingInput) {
                ratingInput.value = value;
            }
            buttons.forEach((btn) => {
                const isSelected = btn.dataset.rating === String(value);
                btn.classList.toggle('bg-primary-container', isSelected);
                btn.classList.toggle('text-on-primary-container', isSelected);
                btn.classList.toggle('bg-surface-container-highest', !isSelected);
                btn.classList.toggle('text-on-surface', !isSelected);
            });
        };

        buttons.forEach((btn) => {
            btn.addEventListener('click', () => setSelected(btn.dataset.rating));
        });
    })();
</script>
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
