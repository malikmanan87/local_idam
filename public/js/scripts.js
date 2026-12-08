/*!
    * Start Bootstrap - SB Admin v7.0.7 (https://startbootstrap.com/template/sb-admin)
    * Copyright 2013-2023 Start Bootstrap
    * Licensed under MIT (https://github.com/StartBootstrap/startbootstrap-sb-admin/blob/master/LICENSE)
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
            try {
                localStorage.setItem('sb|sidebar-toggle', document.body.classList.contains('sb-sidenav-toggled'));
            } catch (e) {
                // Storage blocked (e.g., Tracking Prevention) - ignore
            }
        });
    }

    // ---------------------------------------------------------
    // 2. Theme Toggle Switch (Slider: Kiri = Terang, Kanan = Gelap)
    // ---------------------------------------------------------
    const htmlElement = document.documentElement;
    const themeSwitch = document.getElementById('themeSwitch');

    // Helper: safe element selector
    const getEl = (sel, ctx = document) => ctx.querySelector(sel);

    // Helper: safe localStorage get (returns null if blocked)
    const safeGetItem = (key) => {
        try {
            return localStorage.getItem(key);
        } catch (e) {
            return null;
        }
    };

    // Helper: safe localStorage set (no-op if blocked)
    const safeSetItem = (key, value) => {
        try {
            localStorage.setItem(key, value);
        } catch (e) {
            // Storage blocked (e.g., Tracking Prevention) - ignore
        }
    };

    // Determine initial theme with proper precedence:
    // 1. savedTheme from localStorage (if explicit choice made)
    // 2. system prefers-color-scheme (if no explicit saved choice)
    // 3. light as default
    let savedTheme = safeGetItem('iDam-theme-explicit') || null;
    const prefersDarkSchemes = window.matchMedia('(prefers-color-scheme: dark)');
    const systemMatchesDark = prefersDarkSchemes.matches;

    // If user never explicitly chose a theme, use system preference on first load
    // If they did explicitly choose, honor that choice forevermore
    if (savedTheme === null) {
        // No explicit choice -> use system preference on first load
        savedTheme = systemMatchesDark ? 'dark' : 'light';
        safeSetItem('iDam-theme-explicit', savedTheme);
    }

    // Apply the theme to html element
    htmlElement.setAttribute('data-bs-theme', savedTheme);

    // Set the slider state to match the theme
    // Kiri (uncheck) = Terang, Kanan (check) = Gelap
    if (themeSwitch) {
        themeSwitch.checked = (savedTheme === 'dark');
    }

    // ---------------------------------------------------------
    // 3. Slider Change Handler
    // ---------------------------------------------------------
    if (themeSwitch) {
        themeSwitch.addEventListener('change', (e) => {
            const isChecked = e.target.checked;
            const newTheme = isChecked ? 'dark' : 'light';

            // Update HTML data attribute
            htmlElement.setAttribute('data-bs-theme', newTheme);

            // Mark as explicit choice so it persists even if system changes later
            safeSetItem('iDam-theme-explicit', newTheme);
        });
    } else {
        // Switch not found - default to light theme
        htmlElement.setAttribute('data-bs-theme', 'light');
        safeSetItem('iDam-theme-explicit', 'light');
    }

    // ---------------------------------------------------------
    // 4. Optional: Respect system theme changes while preserving explicit choice
    // ---------------------------------------------------------
    // We already handled this by using 'iDam-theme-explicit' vs 'iDam-theme'
    // If user explicitly chose, system changes are ignored (honor user preference)
    // If user never chose, system preference is used (already set on load)

});