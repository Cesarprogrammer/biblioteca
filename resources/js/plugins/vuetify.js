import 'vuetify/styles';
import '@mdi/font/css/materialdesignicons.css';
import { createVuetify } from 'vuetify';
import { es } from 'vuetify/locale';

let temaGuardado = 'light';
try {
    temaGuardado = localStorage.getItem('tema') || 'light';
} catch {
    // localStorage no disponible
}

export default createVuetify({
    locale: {
        locale: 'es',
        messages: { es },
    },
    theme: {
        defaultTheme: temaGuardado,
        themes: {
            light: {
                colors: {
                    primary: '#1E5B4F',
                    secondary: '#A8743A',
                    background: '#F5F3EE',
                    surface: '#FFFFFF',
                },
            },
            dark: {
                colors: {
                    primary: '#5FB3A1',
                    secondary: '#D9A86A',
                    background: '#121614',
                    surface: '#1C2220',
                },
            },
        },
    },
    defaults: {
        VTextField: { variant: 'outlined', density: 'comfortable' },
        VTextarea: { variant: 'outlined', density: 'comfortable' },
        VAutocomplete: { variant: 'outlined', density: 'comfortable' },
        VSelect: { variant: 'outlined', density: 'comfortable' },
        VBtn: { style: 'text-transform: none; letter-spacing: normal;' },
    },
});
