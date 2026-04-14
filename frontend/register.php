<?php

declare(strict_types=1);

require __DIR__ . '/../backend/auth.php';

auth_start_session();

$error = auth_flash_get('error');

if (auth_is_logged_in()) {
    header('Location: index.html');
    exit;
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
<link href="https://fonts.googleapis.com" rel="preconnect"/>
<link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
<link href="https://fonts.googleapis.com/css2?family=Epilogue:ital,wght@0,100..900;1,100..900&amp;family=Manrope:wght@200..800&amp;family=Space_Grotesk:wght@300..700&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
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
            font-variation-settings: 'FILL' 0, 'wght' 200, 'GRAD' 0, 'opsz' 24;
        }
        .vignette-bg {
            background: radial-gradient(circle, #201f1f 0%, #131313 100%);
        }
        .focused-border-accent:focus-within {
            border-left: 2px solid #8b0000;
        }
    </style>
</head>
<body class="bg-background text-on-surface font-body selection:bg-primary-container selection:text-primary min-h-screen flex flex-col">
<main class="vignette-bg flex-grow flex items-center justify-center p-6 relative overflow-hidden">
<div class="absolute inset-0 opacity-20 pointer-events-none">
<img alt="atmospheric shot of a dusty film projector beam in a dark room with floating smoke particles" class="w-full h-full object-cover grayscale" data-alt="atmospheric shot of a dusty film projector beam in a dark room with floating smoke particles" src="https://lh3.googleusercontent.com/aida-public/AB6AXuBJmJSdnnfwfmfOBNV0VaqqYVyoSm-Yd2GHCQcfK-kKhDJm0Dl7yfnm9J_tzIWDQFqtm6rfq6yDxXik765KVTO8Ov1hdxNxfUWepzj2j3oIW3Cct8XD7qUQZ6oKZU6JY2eK0QGrKpU-Zi2rl7fd2DFiQcxmNWjP8TPeu9s6P8766f7zDrmH5uD26vgh7-LmU9IpwwEbK0O29pQ9tZHDqk5piFPqcylU73fgXGUwFOvkG9RC21v-WzFKTZffl69XyfxpQ5KwgT7ozCuA"/>
</div>
<div class="relative z-10 w-full max-w-[440px]">
<div class="text-center mb-12">
<h1 class="font-headline text-3xl font-black tracking-[0.2em] text-primary mb-2 uppercase">best4last</h1>
<p class="font-label text-xs tracking-widest text-on-surface-variant opacity-60">CREATE YOUR ACCESS</p>
</div>
<div class="bg-surface-container-low border border-white/5 p-10 rounded-lg shadow-2xl">
<div class="flex justify-center mb-8">
<div class="w-14 h-14 rounded-full bg-surface-container-highest flex items-center justify-center">
<span class="material-symbols-outlined text-primary text-3xl" data-icon="person_add">person_add</span>
</div>
</div>
<?php if ($error !== ''): ?>
<div class="mb-6 rounded border border-primary/30 bg-primary-container/10 px-4 py-3 text-sm text-primary font-body">
<?= h($error) ?>
</div>
<?php endif; ?>
<form action="../backend/auth.php?action=register" class="space-y-6" method="post">
<div class="space-y-2">
<label class="font-label text-[10px] tracking-[0.15em] text-on-surface-variant block">FULL NAME</label>
<div class="focused-border-accent transition-all duration-300">
<input autocomplete="name" class="w-full bg-surface-container-lowest border-none px-4 py-3 text-on-surface font-body focus:ring-0 placeholder:text-surface-container-highest" name="name" placeholder="Your name" required type="text"/>
</div>
</div>
<div class="space-y-2">
<label class="font-label text-[10px] tracking-[0.15em] text-on-surface-variant block">EMAIL ADDRESS</label>
<div class="focused-border-accent transition-all duration-300">
<input autocomplete="email" class="w-full bg-surface-container-lowest border-none px-4 py-3 text-on-surface font-body focus:ring-0 placeholder:text-surface-container-highest" name="email" placeholder="name@agency.com" required type="email"/>
</div>
</div>
<div class="space-y-2">
<label class="font-label text-[10px] tracking-[0.15em] text-on-surface-variant block">SECURITY CODE</label>
<div class="focused-border-accent transition-all duration-300">
<input autocomplete="new-password" class="w-full bg-surface-container-lowest border-none px-4 py-3 text-on-surface font-body focus:ring-0 placeholder:text-surface-container-highest" name="password" placeholder="••••••••" required type="password"/>
</div>
</div>
<div class="pt-4">
<button class="w-full bg-primary-container text-on-primary-fixed font-headline font-bold py-4 text-sm tracking-[0.2em] rounded-md hover:bg-[#920703] transition-all duration-300 active:scale-[0.98]" type="submit">
                            JOIN NOW
                        </button>
</div>
</form>
</div>
<div class="mt-8 text-center">
<a class="font-label text-xs tracking-[0.15em] text-on-surface-variant hover:text-primary transition-colors group" href="login.php">
                    ALREADY A MEMBER? <span class="text-primary font-bold">SIGN IN</span>
<div class="h-px w-0 group-hover:w-full bg-primary transition-all duration-300 mx-auto mt-1 opacity-40"></div>
</a>
</div>
</div>
</main>
<footer class="bg-[#0e0e0e] flex flex-col items-center gap-8 w-full border-t border-[#353534]/10 py-16">
<a class="text-[#ffb4a8] text-lg font-bold uppercase" href="index.html">best4last</a>
<div class="flex gap-8">
<a class="font-['Space_Grotesk'] text-xs tracking-widest uppercase text-[#353534] hover:text-[#ffb4a8] transition-opacity opacity-80 hover:opacity-100" href="#">PRIVACY</a>
<a class="font-['Space_Grotesk'] text-xs tracking-widest uppercase text-[#353534] hover:text-[#ffb4a8] transition-opacity opacity-80 hover:opacity-100" href="#">TERMS</a>
<a class="font-['Space_Grotesk'] text-xs tracking-widest uppercase text-[#353534] hover:text-[#ffb4a8] transition-opacity opacity-80 hover:opacity-100" href="movies.php">ARCHIVE</a>
<a class="font-['Space_Grotesk'] text-xs tracking-widest uppercase text-[#353534] hover:text-[#ffb4a8] transition-opacity opacity-80 hover:opacity-100" href="#">CONTACT</a>
</div>
<div class="flex flex-col items-center gap-2">
<div class="font-['Space_Grotesk'] text-[10px] tracking-[0.2em] uppercase text-[#353534] opacity-80">
                Done by Kushal and Adam
            </div>
<div class="font-['Space_Grotesk'] text-[10px] tracking-widest uppercase text-[#353534] opacity-60">
                2024 best4last. ALL RIGHTS RESERVED.
            </div>
</div>
</footer>
</body></html>
