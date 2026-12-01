import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

// SMPL logo colours: navy #02076b (brand-900) and blue #264a9b (accent-600).
const brand = {
    50: '#eef0fc', 100: '#dde1f8', 200: '#bcc3f1', 300: '#929de6', 400: '#6672d8',
    500: '#3f4bc4', 600: '#2731a6', 700: '#161f8a', 800: '#0b1279', 900: '#02076b', 950: '#010445',
};
const accent = {
    50: '#eef3fb', 100: '#dbe5f6', 200: '#b8cbec', 300: '#8daadf', 400: '#5f84cc',
    500: '#3d64b5', 600: '#264a9b', 700: '#1f3d82', 800: '#1b336b', 900: '#182c59', 950: '#0f1b38',
};

/** @type {import('tailwindcss').Config} */
export default {
    // No dark theme: dark: variants (e.g. in Laravel's pagination view) apply only with a .dark class,
    // never just because the operating system is in dark mode.
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            colors: {
                brand,
                accent,
                // Existing views use indigo-* and blue-* throughout; point them at the
                // logo palettes so every page follows the brand without editing each one.
                indigo: brand,
                blue: accent,
            },
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
