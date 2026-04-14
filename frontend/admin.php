<?php

declare(strict_types=1);

require __DIR__ . '/../backend/auth.php';

auth_start_session();

if (!auth_is_logged_in() || auth_user_role() !== 'admin') {
    auth_redirect('/best4last/frontend/login.php');
}

$conn = require __DIR__ . '/../backend/db.php';

$result = $conn->query("SELECT id, name, email, role, display_title FROM users ORDER BY role DESC, id ASC");
$users = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
}

$moviesResult = $conn->query("SELECT id, title, release_year, director, poster_path, image_path FROM movies ORDER BY release_year DESC, id DESC");
$movies = [];
if ($moviesResult) {
    while ($row = $moviesResult->fetch_assoc()) {
        $movies[] = $row;
    }
}

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$flashError = auth_flash_get('error');
$flashSuccess = auth_flash_get('success');

?>
<!DOCTYPE html>
<html class="dark" lang="en">
<head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
  <link href="https://fonts.googleapis.com/css2?family=Epilogue:wght@700;800;900&amp;family=Manrope:wght@400;500;600&amp;family=Space_Grotesk:wght@400;700&amp;display=swap" rel="stylesheet"/>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
</head>
<body class="bg-[#131313] text-[#e5e2e1] font-['Manrope']">

<nav class="bg-[#1c1b1b] flex items-center justify-between px-12 py-6 w-full fixed top-0 z-50">
  <a class="text-2xl font-black tracking-[0.1em] text-[#ffb4a8] font-['Epilogue'] uppercase" href="index.html">best4last</a>
  <div class="flex items-center gap-6 font-['Epilogue'] tracking-tighter font-bold uppercase text-xs">
    <a class="text-[#e5e2e1] hover:text-[#ffb4a8] transition-colors" href="movies.php">ARCHIVE</a>
    <a class="text-[#e5e2e1] hover:text-[#ffb4a8] transition-colors" href="reviews.php">REVIEWS</a>
    <a class="text-[#ffb4a8] border-b-2 border-[#8b0000] pb-1" href="admin.php">ADMIN</a>
    <a class="bg-[#8b0000] hover:bg-[#920703] transition-colors text-[#ffdad4] font-['Space_Grotesk'] text-[10px] tracking-[0.25em] font-bold uppercase px-4 py-2 rounded-md" href="../backend/auth.php?action=logout">LOG OUT</a>
  </div>
</nav>

<main class="pt-28 px-12 pb-16 max-w-6xl mx-auto">
  <div class="flex items-end justify-between mb-10">
    <div>
      <h1 class="font-['Epilogue'] text-5xl font-black tracking-tighter uppercase">Admin Dashboard</h1>
      <p class="text-[#e5e2e1]/60 mt-2">Manage users.</p>
    </div>
  </div>

  <div class="mb-12 overflow-hidden rounded-xl border border-[#353534]/60">
    <div class="bg-[#1c1b1b] px-6 py-4 font-['Space_Grotesk'] text-xs tracking-[0.2em] uppercase text-[#ffb4a8]/80">Add Movie</div>
    <div class="bg-[#131313] p-6">
      <form action="../backend/admin_movies.php?action=create" method="post" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="md:col-span-2">
          <label class="block text-xs tracking-widest uppercase text-[#e5e2e1]/60 mb-2">Title</label>
          <input class="w-full bg-[#0e0e0e] border border-[#353534]/60 rounded-lg px-4 py-3" name="title" required />
        </div>

        <div>
          <label class="block text-xs tracking-widest uppercase text-[#e5e2e1]/60 mb-2">Genre</label>
          <input class="w-full bg-[#0e0e0e] border border-[#353534]/60 rounded-lg px-4 py-3" name="genre" required />
        </div>
        <div>
          <label class="block text-xs tracking-widest uppercase text-[#e5e2e1]/60 mb-2">Release Year</label>
          <input class="w-full bg-[#0e0e0e] border border-[#353534]/60 rounded-lg px-4 py-3" name="release_year" type="number" min="1800" max="2100" required />
        </div>

        <div>
          <label class="block text-xs tracking-widest uppercase text-[#e5e2e1]/60 mb-2">Director</label>
          <input class="w-full bg-[#0e0e0e] border border-[#353534]/60 rounded-lg px-4 py-3" name="director" required />
        </div>
        <div>
          <label class="block text-xs tracking-widest uppercase text-[#e5e2e1]/60 mb-2">Runtime (minutes)</label>
          <input class="w-full bg-[#0e0e0e] border border-[#353534]/60 rounded-lg px-4 py-3" name="runtime_minutes" type="number" min="1" max="600" required />
        </div>

        <div>
          <label class="block text-xs tracking-widest uppercase text-[#e5e2e1]/60 mb-2">Language</label>
          <input class="w-full bg-[#0e0e0e] border border-[#353534]/60 rounded-lg px-4 py-3" name="language" required />
        </div>
        <div>
          <label class="block text-xs tracking-widest uppercase text-[#e5e2e1]/60 mb-2">Visual Fidelity Score</label>
          <input class="w-full bg-[#0e0e0e] border border-[#353534]/60 rounded-lg px-4 py-3" name="visual_fidelity_score" type="number" step="0.1" min="0.1" max="10" required />
        </div>

        <div class="md:col-span-2">
          <label class="block text-xs tracking-widest uppercase text-[#e5e2e1]/60 mb-2">Critic Consensus</label>
          <textarea class="w-full bg-[#0e0e0e] border border-[#353534]/60 rounded-lg px-4 py-3" name="critic_consensus" rows="3" required></textarea>
        </div>

        <div class="md:col-span-2">
          <label class="block text-xs tracking-widest uppercase text-[#e5e2e1]/60 mb-2">Synopsis</label>
          <textarea class="w-full bg-[#0e0e0e] border border-[#353534]/60 rounded-lg px-4 py-3" name="synopsis" rows="4" required></textarea>
        </div>

        <div class="md:col-span-2">
          <label class="block text-xs tracking-widest uppercase text-[#e5e2e1]/60 mb-2">Trailer URL (optional)</label>
          <input class="w-full bg-[#0e0e0e] border border-[#353534]/60 rounded-lg px-4 py-3" name="trailer_url" type="url" />
        </div>

        <div class="md:col-span-2">
          <label class="block text-xs tracking-widest uppercase text-[#e5e2e1]/60 mb-2">Poster Image Upload</label>
          <input class="w-full bg-[#0e0e0e] border border-[#353534]/60 rounded-lg px-4 py-3" name="poster" type="file" accept="image/*" required />
        </div>

        <div class="md:col-span-2 flex justify-end">
          <button class="bg-[#8b0000] hover:bg-[#920703] transition-colors text-[#ffdad4] font-['Space_Grotesk'] text-xs tracking-[0.25em] font-bold uppercase px-6 py-3 rounded-lg" type="submit">Add Movie</button>
        </div>
      </form>
    </div>
  </div>

  <?php if ($flashError !== ''): ?>
    <div class="mb-6 border border-[#8b0000]/40 bg-[#201f1f] px-5 py-4 rounded-lg text-[#ffdad4]">
      <?= h($flashError) ?>
    </div>
  <?php endif; ?>

  <?php if ($flashSuccess !== ''): ?>
    <div class="mb-6 border border-[#5a403c] bg-[#201f1f] px-5 py-4 rounded-lg text-[#ffb4a8]">
      <?= h($flashSuccess) ?>
    </div>
  <?php endif; ?>

  <div class="mb-12 overflow-hidden rounded-xl border border-[#353534]/60">
    <div class="bg-[#1c1b1b] px-6 py-4 font-['Space_Grotesk'] text-xs tracking-[0.2em] uppercase text-[#ffb4a8]/80">Movies</div>
    <div class="overflow-x-auto bg-[#131313]">
      <table class="min-w-full text-left">
        <thead class="bg-[#201f1f] text-[#e5e2e1]/70 text-xs uppercase tracking-widest">
          <tr>
            <th class="px-6 py-4">ID</th>
            <th class="px-6 py-4">Title</th>
            <th class="px-6 py-4">Year</th>
            <th class="px-6 py-4">Director</th>
            <th class="px-6 py-4"></th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[#353534]/40">
          <?php foreach ($movies as $m): ?>
            <?php $mid = (int) ($m['id'] ?? 0); ?>
            <tr class="hover:bg-[#201f1f]/60 transition-colors">
              <td class="px-6 py-4 text-sm text-[#e5e2e1]/80"><?= (int) $mid ?></td>
              <td class="px-6 py-4 text-sm font-semibold"><?= h((string) ($m['title'] ?? '')) ?></td>
              <td class="px-6 py-4 text-sm text-[#e5e2e1]/80"><?= h((string) ($m['release_year'] ?? '')) ?></td>
              <td class="px-6 py-4 text-sm text-[#e5e2e1]/80"><?= h((string) ($m['director'] ?? '')) ?></td>
              <td class="px-6 py-4 text-right">
                <?php if ($mid > 0): ?>
                  <form action="../backend/admin_movies.php?action=delete" method="post" onsubmit="return confirm('Delete this movie? This will also delete its reviews.');">
                    <input type="hidden" name="movie_id" value="<?= (int) $mid ?>"/>
                    <button class="border border-[#8b0000]/40 text-[#ffdad4] px-4 py-2 rounded-lg hover:border-[#ffb4a8]/40 hover:text-[#ffb4a8] transition-colors text-xs tracking-widest uppercase font-['Space_Grotesk']" type="submit">Remove</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="overflow-hidden rounded-xl border border-[#353534]/60">
    <div class="bg-[#1c1b1b] px-6 py-4 font-['Space_Grotesk'] text-xs tracking-[0.2em] uppercase text-[#ffb4a8]/80">Users</div>
    <div class="overflow-x-auto bg-[#131313]">
      <table class="min-w-full text-left">
        <thead class="bg-[#201f1f] text-[#e5e2e1]/70 text-xs uppercase tracking-widest">
          <tr>
            <th class="px-6 py-4">ID</th>
            <th class="px-6 py-4">Name</th>
            <th class="px-6 py-4">Email</th>
            <th class="px-6 py-4">Role</th>
            <th class="px-6 py-4">Title</th>
            <th class="px-6 py-4"></th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[#353534]/40">
          <?php foreach ($users as $u): ?>
            <?php
              $uid = (int) ($u['id'] ?? 0);
              $role = (string) ($u['role'] ?? 'user');
              $canDelete = ($role !== 'admin') && ($uid !== auth_user_id());
            ?>
            <tr class="hover:bg-[#201f1f]/60 transition-colors">
              <td class="px-6 py-4 text-sm text-[#e5e2e1]/80"><?= (int) $uid ?></td>
              <td class="px-6 py-4 text-sm font-semibold"><?= h((string) ($u['name'] ?? '')) ?></td>
              <td class="px-6 py-4 text-sm text-[#e5e2e1]/80"><?= h((string) ($u['email'] ?? '')) ?></td>
              <td class="px-6 py-4 text-sm"><?= h($role) ?></td>
              <td class="px-6 py-4 text-sm text-[#e5e2e1]/80"><?= h((string) ($u['display_title'] ?? '')) ?></td>
              <td class="px-6 py-4 text-right">
                <?php if ($canDelete): ?>
                  <form action="../backend/admin_users.php?action=delete" method="post" onsubmit="return confirm('Delete this user? This will also delete their reviews.');">
                    <input type="hidden" name="user_id" value="<?= (int) $uid ?>"/>
                    <button class="border border-[#8b0000]/40 text-[#ffdad4] px-4 py-2 rounded-lg hover:border-[#ffb4a8]/40 hover:text-[#ffb4a8] transition-colors text-xs tracking-widest uppercase font-['Space_Grotesk']" type="submit">Remove</button>
                  </form>
                <?php else: ?>
                  <span class="text-xs text-[#e5e2e1]/40 font-['Space_Grotesk'] tracking-widest uppercase">Protected</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>

</body>
</html>
