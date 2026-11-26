import defaultTheme from 'tailwindcss/defaultTheme';

/**
 * Design tokens LapangIn — lihat docs/DESIGN.md bagian 2.
 *
 * @type {import('tailwindcss').Config}
 */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './app/**/*.php',
    ],
    theme: {
        extend: {
            fontFamily: {
                display: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                mono: ['"JetBrains Mono"', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                canvas: '#F8F9F7',
                surface: '#FFFFFF',
                subtle: '#F1F4EF',
                hairline: '#E4E7E2',
                ink: {
                    DEFAULT: '#111814',
                    secondary: '#5A655E',
                    muted: '#8A948E',
                },
                court: {
                    DEFAULT: '#0F766E',
                    hover: '#115E59',
                    tint: '#F0FDFA',
                    soft: '#CCFBF1',
                    ring: '#99F6E4',
                },
                // Warna permukaan ilustrasi lapangan per cabang olahraga
                turf: '#2E6B4A',
                hardcourt: '#2F5D6E',
                padel: '#2C4F7C',
                parquet: '#A8643A',
            },
            borderRadius: {
                lg: '8px',
                xl: '12px',
                '2xl': '16px',
            },
            boxShadow: {
                rest: '0 1px 2px rgba(17, 24, 20, 0.05)',
                lift: '0 8px 24px rgba(17, 24, 20, 0.08)',
                panel: '0 1px 2px rgba(17, 24, 20, 0.04), 0 12px 32px -12px rgba(17, 24, 20, 0.12)',
            },
            letterSpacing: {
                label: '0.08em',
            },
        },
    },
    plugins: [],
};
