<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>TTBDO Admin Portal | UP Cebu</title>

    <!-- Favicon (Default Laravel Favicon) -->
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <!-- Google Fonts: UP Authorized Typefaces -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Arsenal:ital,wght@0,400;0,700;1,400;1,700&family=Libre+Baskerville:ital,wght@0,400;0,700;1,400&family=MonteCarlo&family=Source+Sans+3:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400;1,600&family=Source+Serif+4:ital,opsz,wght@0,8..60,400;0,8..60,600;0,8..60,700;1,8..60,400;1,8..60,700&family=Style+Script&display=swap" rel="stylesheet">

    <!-- Tailwind CSS v4 Play CDN -->
    <script src="https://unpkg.com/@tailwindcss/browser@4"></script>
    <!-- SweetAlert2 & Animate.css -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />

    <style>
        /* Sleek Balanced SweetAlert2 */
        div.swal2-container { padding: 1rem !important; }
        div.swal2-popup {
            width: 24rem !important;
            max-width: calc(100vw - 2rem) !important;
            padding: 1.4rem 1.6rem !important;
            border-radius: 1.25rem !important;
            font-size: 0.95rem !important;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.18), 0 10px 10px -5px rgba(0, 0, 0, 0.08) !important;
        }
        div.swal2-popup.swal2-toast {
            width: auto !important;
            max-width: 23rem !important;
            padding: 0.75rem 1.1rem !important;
            border-radius: 0.85rem !important;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.12) !important;
        }
        .swal2-toast .swal2-title { font-size: 0.92rem !important; font-weight: 700 !important; margin: 0 !important; padding: 0 !important; }
        .swal2-toast .swal2-html-container { font-size: 0.84rem !important; margin: 0.2rem 0 0 0 !important; color: #5A554D !important; }
        .swal2-toast .swal2-icon { width: 1.6rem !important; height: 1.6rem !important; margin: 0 0.6rem 0 0 !important; min-width: 1.6rem !important; }
        .swal2-icon { width: 3.4rem !important; height: 3.4rem !important; margin: 0.35rem auto 0.9rem auto !important; transform: scale(0.92); }
        .swal2-icon .swal2-icon-content { font-size: 1.8rem !important; }
        .swal2-title { font-size: 1.2rem !important; font-weight: 700 !important; color: #26231F !important; margin: 0 0 0.45rem 0 !important; padding: 0 !important; line-height: 1.35 !important; }
        .swal2-html-container { font-size: 0.92rem !important; color: #5A554D !important; margin: 0 0 1rem 0 !important; line-height: 1.5 !important; }
        .swal2-actions { margin-top: 0.65rem !important; gap: 0.5rem !important; }
        .swal2-actions button { font-size: 0.88rem !important; font-weight: 600 !important; padding: 0.55rem 1.2rem !important; border-radius: 0.55rem !important; min-height: auto !important; }
        .swal2-actions button
        .swal2-timer-progress-bar { height: 3.5px !important; background: #D4A017 !important; }
    </style>
    <style type="text/tailwindcss">
        @theme {
            --color-maroon-dark: #4D0A0C;
            --color-maroon-base: #7B1113;
            --color-maroon-hover: #911618;
            --color-green-base: #014421;
            --color-green-dark: #002B15;
            --color-gold-base: #D4A017;
            --color-gold-light: #F4E7C0;
            --color-cream-bg: #F3EBDD;
            --color-cream-soft: #FBF8F2;
            --color-ink-base: #26231F;
            --color-ink-muted: #5A554D;
            --font-heading: "Arsenal", "Libertinus Sans", sans-serif;
            --font-title: "Arsenal", "Libertinus Sans", sans-serif;
            --font-serif: "Arsenal", "Libertinus Sans", sans-serif;
            --font-sans: "Source Sans 3", "Open Sans", Roboto, sans-serif;
            --font-official-serif: "Source Serif 4", "Libre Baskerville", Georgia, serif;
            --font-script: "Style Script", "MonteCarlo", cursive;
            --font-logotype: "Padayon", "Arsenal", sans-serif;
        }
        body { font-family: var(--font-sans); font-size: 0.95rem; line-height: 1.55; }
        h1, h2, h3, h4, h5, h6, .font-heading, .font-title, .font-serif { font-family: var(--font-heading); }
        .swal2-title { font-family: var(--font-heading) !important; }
        .swal2-html-container { font-family: var(--font-sans) !important; }
    </style>

    <!-- ============ QUICK LOGIN ANIMATION: styles (delete together with the Quick Login section before deployment) ============ -->
    <style>
        /* Role button: stays put on hover (the maroon hover is untouched); a selected role gets a colored ring + check badge */
        .role-btn { position: relative; }
        .role-btn.role-selected {
            box-shadow: 0 0 0 2px var(--role-ring), 0 8px 16px -6px var(--role-ring);
        }
        .role-btn.role-selected::after {
            content: "\2713";
            position: absolute;
            top: -7px;
            right: -7px;
            width: 17px;
            height: 17px;
            border-radius: 9999px;
            background: var(--role-ring);
            color: #fff;
            font-size: 10px;
            font-weight: 800;
            line-height: 17px;
            text-align: center;
            animation: role-check-in 0.3s cubic-bezier(0.2, 0.9, 0.3, 1.4);
        }
        .role-btn.role-dim { opacity: 0.55; }
        .role-btn.role-dim:hover { opacity: 1; }
        .role-btn.role-pop { animation: role-pop 0.38s ease-out; }

        @keyframes role-pop {
            0%   { transform: scale(1); }
            40%  { transform: scale(1.09); }
            100% { transform: scale(1); }
        }
        @keyframes role-check-in {
            0%   { transform: scale(0); }
            100% { transform: scale(1); }
        }

        /* "Signing in as ..." chip that slides in above the form */
        .role-chip-wrap {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease, margin-bottom 0.3s ease;
        }
        .role-chip-wrap.open { max-height: 3rem; margin-bottom: 1rem; }
        .role-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.4rem 0.8rem;
            border-radius: 9999px;
            border: 1px solid var(--chip-border, transparent);
            background: var(--chip-bg, transparent);
            color: var(--chip-text, inherit);
            font-size: 0.75rem;
            font-weight: 600;
        }
        .role-chip.chip-in { animation: chip-in 0.38s cubic-bezier(0.2, 0.9, 0.3, 1.2); }
        .role-chip-dot { width: 0.5rem; height: 0.5rem; border-radius: 9999px; background: var(--chip-text, currentColor); }
        @keyframes chip-in {
            0%   { opacity: 0; transform: translateY(-8px) scale(0.96); }
            100% { opacity: 1; transform: translateY(0) scale(1); }
        }

        /* Role-colored bar that sweeps across the top of the card */
        .card-accent {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--accent, transparent);
            transform: scaleX(0);
            transform-origin: left;
        }
        .card-accent.sweep { animation: accent-sweep 0.5s ease-out forwards; }
        @keyframes accent-sweep {
            0%   { transform: scaleX(0); }
            100% { transform: scaleX(1); }
        }

        /* Gentle pulse on the Login button once the details are filled in */
        .cta-pulse { animation: cta-pulse 1.1s ease-out 2; }
        @keyframes cta-pulse {
            0%   { box-shadow: 0 0 0 0 var(--accent-soft, rgba(212, 160, 23, 0.55)); }
            100% { box-shadow: 0 0 0 12px rgba(0, 0, 0, 0); }
        }

        @media (prefers-reduced-motion: no-preference) {
            @keyframes login-arrive {
                from { opacity: 0.25; transform: translateY(14px); }
                to   { opacity: 1; transform: translateY(0); }
            }
            .login-entrance { animation: login-arrive 600ms ease-out backwards; }
            .login-entrance-card { animation-delay: 90ms; }
            .login-entrance-roles { animation-delay: 180ms; }
        }

        @media (prefers-reduced-motion: reduce) {
            .role-btn.role-pop,
            .role-btn.role-selected::after,
            .role-chip.chip-in,
            .card-accent.sweep,
            .cta-pulse { animation: none; }
            .card-accent.sweep { transform: scaleX(1); }
            .role-chip-wrap { transition: none; }
        }
    </style>
    <!-- ============ /QUICK LOGIN ANIMATION: styles ============ -->
</head>
<body class="bg-cream-bg text-ink-base min-h-screen flex flex-col items-center justify-center p-4 sm:p-6 antialiased">

    <!-- Brand Header -->
    <div class="login-entrance mb-8 text-center">
        <a href="{{ route('home') }}" class="inline-flex flex-col items-center gap-3 group">
            <div class="bg-white rounded-2xl p-3 shadow-md border border-border-card transition-transform group-hover:scale-105">
                <img src="{{ asset('assets/ttbdo-full-logo.png') }}" alt="UP Cebu TTBDO Logo" class="h-12 sm:h-14 w-auto object-contain" />
            </div>
            <div>
                <span class="block text-[11px] uppercase tracking-[2px] font-bold text-green-base">
                    UNIVERSITY OF THE PHILIPPINES CEBU
                </span>
                <span class="block font-serif text-xl sm:text-2xl font-bold text-maroon-base leading-tight mt-0.5">
                    Technology Transfer &amp; Business Development Office
                </span>
            </div>
        </a>
    </div>

    <!-- Login Card -->
    <div class="login-entrance login-entrance-card w-full max-w-md bg-white rounded-3xl shadow-xl border border-border-card overflow-hidden">
        <div class="bg-maroon-dark text-white p-6 sm:p-8 text-center relative">
            <!-- Quick Login animation: role-colored bar (delete with the Quick Login section) -->
            <div id="card-accent" class="card-accent"></div>
            <div class="absolute -bottom-4 left-1/2 -translate-x-1/2 w-8 h-8 rounded-full bg-gold-base border-4 border-white flex items-center justify-center text-maroon-dark shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                </svg>
            </div>
            <h1 class="font-serif text-2xl font-bold text-white tracking-tight">
                Staff Administration Portal
            </h1>
            <p class="text-xs text-cream-bg/80 mt-1">
                Authorized Personnel &amp; Office Editors
            </p>
        </div>

        <div class="p-6 sm:p-8 pt-8">
            @if ($errors->any())
            <div class="mb-5 p-3.5 bg-red-50 border border-red-200 rounded-xl text-red-800 text-xs flex items-center gap-2.5">
                <svg class="w-4 h-4 shrink-0 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
                <div>
                    {{ $errors->first() }}
                </div>
            </div>
            @endif

            @if (session('success_message'))
            <div class="mb-5 p-3.5 bg-green-50 border border-green-200 rounded-xl text-green-800 text-xs flex items-center gap-2.5">
                <svg class="w-4 h-4 shrink-0 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <div>
                    {{ session('success_message') }}
                </div>
            </div>
            @endif

            <!-- Quick Login animation: "Signing in as ..." chip (delete with the Quick Login section) -->
            <div id="role-chip-wrap" class="role-chip-wrap" aria-live="polite">
                <div id="role-chip" class="role-chip"></div>
            </div>

            <form action="{{ route('admin.login') }}" method="POST" autocomplete="off" class="space-y-4" id="admin-login-form">
                @csrf

                <div>
                    <label for="identity" class="block text-xs font-bold uppercase tracking-wider text-ink-base mb-1.5">
                        UP Mail / Username
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-ink-muted">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                            </svg>
                        </div>
                        <input type="text" id="identity" name="identity" required autofocus
                            value="{{ old('identity') }}"
                            placeholder="Enter your UP mail or username"
                            class="w-full pl-10 pr-3.5 py-2.5 bg-cream-soft border border-border-card rounded-xl text-xs sm:text-sm text-ink-base focus:bg-white focus:border-maroon-base focus:outline-none transition-colors" />
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold uppercase tracking-wider text-ink-base mb-1.5">
                        Security Password
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-ink-muted">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                            </svg>
                        </div>
                        <input type="password" id="password" name="password" required
                            placeholder="Enter your password"
                            class="w-full pl-10 pr-3.5 py-2.5 bg-cream-soft border border-border-card rounded-xl text-xs sm:text-sm text-ink-base focus:bg-white focus:border-maroon-base focus:outline-none transition-colors" />
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs pt-1">
                    <label class="flex items-center gap-2 cursor-pointer select-none text-ink-muted">
                        <input type="checkbox" name="remember" value="1" class="rounded border-border-card text-maroon-base focus:ring-maroon-base">
                        <span>Remember session</span>
                    </label>
                </div>

                <button type="submit" id="login-submit-btn"
                    class="w-full mt-2 py-3 px-4 rounded-xl bg-maroon-base hover:bg-maroon-hover text-white text-xs sm:text-sm font-bold shadow-md hover:shadow-lg active:scale-98 transition-all flex items-center justify-center gap-2 cursor-pointer">
                    <span>Login</span>
                    <svg class="w-4 h-4 text-gold-base" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                    </svg>
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-border-card text-center">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-muted hover:text-maroon-base transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    <span>Return to Public Portal</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Quick Credentials Hint & Role Autofill -->
    <div class="login-entrance login-entrance-roles mt-6 text-center text-xs text-ink-muted max-w-md w-full">
        <span class="block mb-2 font-bold uppercase tracking-wider text-[10.5px] text-ink-base">Quick Login by Role:</span>
        <div class="flex items-center justify-center gap-2 flex-wrap">
            <button type="button" data-role="director" onclick="selectRole(this, 'director@gmail.com', 'password')"
                class="role-btn px-3 py-1.5 rounded-xl bg-white border border-border-card hover:border-maroon-hover hover:bg-maroon-hover hover:text-cream-soft text-xs font-bold text-ink-base transition-all shadow-2xs cursor-pointer">
                Director <span class="text-gold-deep text-[10px] block font-semibold">(Reviewer / Comments)</span>
            </button>
            <button type="button" data-role="admin" onclick="selectRole(this, 'admin@gmail.com', 'password')"
                class="role-btn px-3 py-1.5 rounded-xl bg-white border border-border-card hover:border-maroon-base hover:bg-maroon-hover hover:text-cream-soft text-xs font-bold transition-all text-ink-base shadow-2xs cursor-pointer">
                Admin <span class="text-gold-deep text-[10px] block font-semibold ">(Approver / Edit)</span>
            </button>
            <button type="button" data-role="staff" onclick="selectRole(this, 'staff@gmail.com', 'password')"
                class="role-btn px-3 py-1.5 rounded-xl bg-white border border-border-card hover:border-maroon-hover hover:bg-maroon-hover hover:text-cream-soft text-xs font-bold text-ink-base transition-all shadow-2xs cursor-pointer">
                Staff <span class="text-gold-deep    text-[10px] block font-semibold">(Full Access / Operations)</span>
            </button>
        </div>
    </div>

    <!-- ============ QUICK LOGIN ANIMATION: script (delete together with the Quick Login section before deployment) ============ -->
    <script>
    // Colors per role: "accent" shows on the dark maroon header, "ring" and "chip" on the light parts
    const QUICK_ROLES = {
        director: { label: 'Director', sub: 'Reviewer / Comments',      accent: '#D4A017', ring: '#D4A017', chipBg: '#FBF3DC', chipText: '#7A5C00', chipBorder: '#E9D28A', pulse: 'rgba(212, 160, 23, 0.55)' },
        admin:    { label: 'Admin',    sub: 'Approver / Edit',          accent: '#E26D6F', ring: '#7B1113', chipBg: '#FBEAEA', chipText: '#7B1113', chipBorder: '#E8B4B5', pulse: 'rgba(123, 17, 19, 0.45)' },
        staff:    { label: 'Staff',    sub: 'Full Access / Operations', accent: '#34D399', ring: '#014421', chipBg: '#E6F4EC', chipText: '#014421', chipBorder: '#A9D8BD', pulse: 'rgba(1, 68, 33, 0.45)' }
    };

    const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const identityInput = document.getElementById('identity');
    const passwordInput = document.getElementById('password');
    const loginForm = document.getElementById('admin-login-form');
    const loginBtn = document.getElementById('login-submit-btn');
    const roleButtons = document.querySelectorAll('.role-btn');
    const chipWrap = document.getElementById('role-chip-wrap');
    const chip = document.getElementById('role-chip');
    const cardAccent = document.getElementById('card-accent');

    let typingToken = 0;   // a new click cancels any typing that is still running
    let isTyping = false;

    // Restart a CSS animation class on an element
    function replay(el, cls) {
        el.classList.remove(cls);
        void el.offsetWidth;
        el.classList.add(cls);
    }

    // Types text into an input one letter at a time; resolves false if a newer click interrupted it
    function typeInto(input, text, speed) {
        return new Promise(function (resolve) {
            const token = typingToken;
            let i = 0;
            input.value = '';
            (function step() {
                if (token !== typingToken) { resolve(false); return; }
                if (i >= text.length) { resolve(true); return; }
                input.value += text.charAt(i++);
                setTimeout(step, speed);
            })();
        });
    }

    function clearRoleSelection() {
        typingToken++;
        isTyping = false;
        roleButtons.forEach(function (b) {
            b.classList.remove('role-selected', 'role-dim', 'role-pop');
            b.setAttribute('aria-pressed', 'false');
        });
        chipWrap.classList.remove('open');
        cardAccent.classList.remove('sweep');
    }

    async function selectRole(btn, email, pass) {
        const role = QUICK_ROLES[btn.dataset.role];
        const token = ++typingToken;

        // 1. The clicked button pops and gets a ring + check badge; the others fade back
        roleButtons.forEach(function (b) {
            const isThis = b === btn;
            b.classList.toggle('role-selected', isThis);
            b.classList.toggle('role-dim', !isThis);
            b.classList.remove('role-pop');
            b.setAttribute('aria-pressed', isThis ? 'true' : 'false');
        });
        btn.style.setProperty('--role-ring', role.ring);
        replay(btn, 'role-pop');

        // 2. "Signing in as ..." chip slides in
        chip.style.setProperty('--chip-bg', role.chipBg);
        chip.style.setProperty('--chip-text', role.chipText);
        chip.style.setProperty('--chip-border', role.chipBorder);
        chip.textContent = '';
        const dot = document.createElement('span');
        dot.className = 'role-chip-dot';
        const label = document.createElement('span');
        label.innerHTML = 'Signing in as <strong></strong> · <span style="font-weight:500"></span>';
        label.querySelector('strong').textContent = role.label;
        label.querySelector('span').textContent = role.sub;
        chip.appendChild(dot);
        chip.appendChild(label);
        chipWrap.classList.add('open');
        replay(chip, 'chip-in');

        // 3. Role-colored bar sweeps across the top of the card
        cardAccent.style.setProperty('--accent', role.accent);
        replay(cardAccent, 'sweep');

        // 4. The details fill in letter by letter (instantly if the system prefers reduced motion)
        loginBtn.classList.remove('cta-pulse');
        if (reduceMotion) {
            identityInput.value = email;
            passwordInput.value = pass;
        } else {
            isTyping = true;
            const emailDone = await typeInto(identityInput, email, 22);
            if (!emailDone) return;
            const passDone = await typeInto(passwordInput, pass, 40);
            if (!passDone) return;
            isTyping = false;
        }
        if (token !== typingToken) return;

        // 5. Nudge the Login button, ready for Enter
        loginBtn.style.setProperty('--accent-soft', role.pulse);
        replay(loginBtn, 'cta-pulse');
        loginBtn.focus({ preventScroll: true });
    }

    // Do not submit half-typed details
    loginForm.addEventListener('submit', function (e) {
        if (isTyping) e.preventDefault();
    });

    // Typing in the email box by hand means no quick role is selected any more
    identityInput.addEventListener('input', clearRoleSelection);
    </script>
    <!-- ============ /QUICK LOGIN ANIMATION: script ============ -->
</body>
</html>
