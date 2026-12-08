/*!
    * Start Bootstrap - SB Admin v7.0.7 (https://startbootstrap.com/template/sb-admin)
    * Copyright 2013-2023 Start Bootstrap
    * Licensed under MIT (https://github.com/StartBootstrap/startbootstrap-sb-admin/blob/master/LICENSE)
    */
// 
// Scripts
// 

window.addEventListener('DOMContentLoaded', event => {

    // Toggle the side navigation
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

    // Theme Toggle Functionality
    const themeToggle = document.getElementById('btnThemeToggle');
    const themeIconNight = document.getElementById('themeIconNight');
    const themeIconDay = document.getElementById('themeIconDay');
    const prefersDarkScheme = window.matchMedia('(prefers-color-scheme: dark)');

    // Check for saved theme preference or system preference
    const savedTheme = localStorage.getItem('iDam-theme');
    const systemMatchesDark = prefersDarkScheme.matches;

    if (savedTheme === 'dark' || (!savedTheme && systemMatchesDark)) {
        document.body.setAttribute('data-bs-theme', 'dark');
        themeIconNight.classList.add('d-none');
        themeIconDay.classList.remove('d-none');
    } else {
        document.body.setAttribute('data-bs-theme', 'light');
        themeIconNight.classList.remove('d-none');
        themeIconDay.classList.add('d-none');
    }

    // Toggle theme on button click
    themeToggle.addEventListener('click', () => {
        const currentTheme = document.body.getAttribute('data-bs-theme');
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';

        document.body.setAttribute('data-bs-theme', newTheme);
        localStorage.setItem('iDam-theme', newTheme);

        // Update icons
        if (newTheme === 'dark') {
            themeIconNight.classList.add('d-none');
            themeIconDay.classList.remove('d-none');
        } else {
            themeIconNight.classList.remove('d-none');
            themeIconDay.classList.add('d-none');
        }
    });
});