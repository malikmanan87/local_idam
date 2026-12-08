/*!
    * Start Bootstrap - SB Admin v7.0.7 (https://startbootstrap.com/template/sb-admin)
    * Copyright 2013-2023 Start Bootstrap
    * Licensed under MIT (https://github.com/StartBootbootstrap/startbootstrap-sb-admin/blob/master/LICENSE)
    */
// 
// Scripts
// 

window.addEventListener('DOMContentLoaded', event => {

    // ---------------------------------------------------------
    // 1. Toggle the side navigation
    // ---------------------------------------------------------
    const sidebarToggle = document.body.querySelector('#sidebarToggle');
    if (sidebarToggle) {
        // Uncomment Below to persist sidebar toggle between refreshes
        // if (localStorage.getItem('sb|sidebar-toggle') === 'true') {
        //     document.body.classList.toggle('sb-sidenav-toggled');
        // }
        sidebarToggle.addEventListener('click', event => {
            event.preventDefault();
            document.body.classList.toggle('sb-sidenav-toggled');
            localStorage.setItem('sb|sidebar-toggle', document.body.classList.contains('sb-sidenav-toggled'));
        });
    }

    // ---------------------------------------------------------
    // 2. Theme Toggle Functionality (REVISED & ROBUST)
    // ---------------------------------------------------------
    const htmlElement = document.documentElement;
    const themeToggle = document.getElementById('btnThemeToggle');
    const themeIconNight = document.getElementById('themeIconNight');
    const themeIconDay = document.getElementById('themeIconDay');
    const prefersDarkScheme = window.matchMedia('(prefers-color-scheme: dark)');

    // Helper: safe element access with fallback
    const $(sel, ctx = document) => ctx.querySelector(sel);

    // Determine initial theme with proper precedence:
    // 1. savedTheme from localStorage (if explicit choice made)
    // 2. system prefers-color-scheme (if no explicit saved choice)
    // 3. light as default
    let savedTheme = localStorage.getItem('iDam-theme-explicit') || null;
    const systemMatchesDark = prefersDarkScheme.matches;

    // If user never explicitly chose a theme, use system preference
    // If they did explicitly choose, honor that choice forevermore
    if (savedTheme === null) {
        // No explicit choice -> use system preference on first load
        savedTheme = systemMatchesDark ? 'dark' : 'light';
        localStorage.setItem('iDam-theme-explicit', savedTheme);
    }

    // Apply the theme
    htmlElement.setAttribute('data-bs-theme', savedTheme);

    // Update icons based on current theme
    function updateThemeIcons(isDark) {
        if (isDark) {
            themeIconNight.classList.add('d-none');
            themeIconDay.classList.remove('d-none');
        } else {
            themeIconNight.classList.remove('d-none');
            themeIconDay.classList.add('d-none');
        }
    }

    // Set initial icon state
    updateThemeIcons(savedTheme === 'dark');

    // ---------------------------------------------------------
    // 3. Theme Toggle Button Click Handler
    // ---------------------------------------------------------
    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            const currentTheme = htmlElement.getAttribute('data-bs-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';

            // Update HTML data attribute
            htmlElement.setAttribute('data-bs-theme', newTheme);

            // Mark as explicit choice so it persists even if system changes later
            localStorage.setItem('iDam-theme-explicit', newTheme);

            // Update icons
            updateThemeIcons(newTheme === 'dark');
        });
    } else {
        // Button not found - log for debugging (remove in production if desired)
        // console.warn('[i-DAM] Theme toggle button #btnThemeToggle not found in DOM');
    }

    // ---------------------------------------------------------
    // 4. Optional: Respect system theme changes while preserving explicit choice
    // ---------------------------------------------------------
    // We already handled this by using 'iDam-theme-explicit' vs 'iDam-theme'
    // If user explicitly chose, system changes are ignored (honor user preference)
    // If user never chose, system preference is used (already set on load)

});