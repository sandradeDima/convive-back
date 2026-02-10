/** @type {import('tailwindcss').Config} */
export default {
    // Forzamos el modo claro siempre (sin dark mode)
    darkMode: false,
    
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './resources/**/*.vue',
    ],
    
    theme: {
        extend: {
            colors: {
                // Color corporativo de Condolink
                'condo-green': '#30ae81',
            },
        },
    },
    
    plugins: [],
};
