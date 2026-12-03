/**
 * Shared by the public website and the customer dashboard; mirrors the former Play CDN config.
 * The font family is locale-dependent, so it is read from a CSS variable that the
 * layout sets (Plus Jakarta Sans for LTR, Tajawal for RTL).
 *
 * @type {import('tailwindcss').Config}
 */
export default {
    darkMode: 'class',
    content: [
        './resources/views/**/*.blade.php',
        './app/**/*.php',
        './lang/**/*.php',
        './resources/lang/**/*.php',
    ],
    theme: {
        extend: {
            colors: {
                softel: {
                    black: '#010101',
                    blue: '#009EE0',
                    'blue-hover': '#0088c2',
                    'blue-light': '#f0f9ff',
                    'blue-subtle': '#e0f2fe',
                    'gray-dark': '#111111',
                    'gray-card': '#181818',
                    'gray-border': '#262626',
                    dark: '#0B0F14',
                    'dark-alt': '#0e141b',
                    'dark-card': '#111820',
                    'dark-border': '#26313C',
                    'dark-muted': '#94A3B8',
                    'dark-foreground': '#F8FAFC',
                },
            },
            fontFamily: {
                sans: ['var(--font-locale)', 'system-ui', 'sans-serif'],
            },
        },
    },
    plugins: [],
};
