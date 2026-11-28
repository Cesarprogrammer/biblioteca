// v-revelar: aparece suavemente al entrar en pantalla. v-revelar="150" añade un retraso en ms.
// Lo que ya está visible al montarse se muestra enseguida; si el observador no llega a dispararse
// (navegadores antiguos, pestañas en segundo plano), un temporizador garantiza que nada quede oculto.

const enPantalla = (el) => {
    const r = el.getBoundingClientRect();
    return r.top < window.innerHeight && r.bottom > 0;
};

const mostrar = (el) => {
    el.classList.add('visible');
    observador?.unobserve(el);
    clearTimeout(el._revelarSeguro);
};

const observador =
    typeof IntersectionObserver !== 'undefined'
        ? new IntersectionObserver(
              (entradas) => {
                  for (const e of entradas) if (e.isIntersecting) mostrar(e.target);
              },
              { threshold: 0.12, rootMargin: '0px 0px -40px 0px' },
          )
        : null;

export default {
    mounted(el, binding) {
        if (!observador || window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) return;

        el.classList.add('revelar');
        if (binding.value) el.style.setProperty('--retraso', `${binding.value}ms`);
        observador.observe(el);

        requestAnimationFrame(() => {
            if (enPantalla(el)) mostrar(el);
        });

        // Red de seguridad: si tras 2,5 s sigue sin mostrarse estando en pantalla, mostrarlo
        el._revelarSeguro = setTimeout(() => {
            if (!el.classList.contains('visible') && enPantalla(el)) mostrar(el);
        }, 2500);
    },
    unmounted(el) {
        observador?.unobserve(el);
        clearTimeout(el._revelarSeguro);
    },
};
