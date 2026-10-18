import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Colours come from the Figma file "Ijoi Restaurant Inventory System".
 * Use these names (bg-brand, text-ink-secondary, ...) instead of raw hex
 * values so every module looks the same.
 */

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand: '#f0be00',   // brand/primary
                sidebar: '#161f2b', // sidebar/bg
                page: '#f5f5f3',    // surface/page
                muted: '#f3f3f1',   // surface/muted
                line: '#e5e7eb',    // border/default
                ink: {
                    DEFAULT: '#161f2b',   // text/primary
                    secondary: '#6b7280', // text/secondary
                    link: '#8a6100',      // text/link
                },
                success: { bg: '#e6f4ea', fg: '#1e7b34' },
                warning: { bg: '#fdf1d3', fg: '#8a6100' },
                danger: { bg: '#fde8e8', fg: '#b42318' },
            },
        },
    },

    plugins: [forms],
};
