document.addEventListener('DOMContentLoaded', () => {
    const root = document.documentElement;
    const themeBtn = document.getElementById('theme-toggle');

    const aggiornaTema = (tema) => {
        root.dataset.theme = tema;
        if (themeBtn) {
            themeBtn.title = tema === 'dark' ? 'Passa al tema chiaro' : 'Passa al tema scuro';
        }
    };

    aggiornaTema(root.dataset.theme);

    themeBtn?.addEventListener('click', () => {
        const nuovo = root.dataset.theme === 'dark' ? 'light' : 'dark';
        localStorage.setItem('tema', nuovo);
        aggiornaTema(nuovo);
    });

    matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
        if (!localStorage.getItem('tema')) {
            aggiornaTema(e.matches ? 'dark' : 'light');
        }
    });

    // Overlay caricamento navigazione
    const overlay = document.createElement('div');
    overlay.className = 'page-loader-overlay';
    overlay.setAttribute('aria-live', 'polite');
    overlay.innerHTML = '<div class="page-loader-card"><div class="page-loader-ring"></div><span>Caricamento orario...</span></div>';
    document.body.appendChild(overlay);

    let loaderTimer = null;
    const mostraLoader = (ritardo = 150) => {
        clearTimeout(loaderTimer);
        loaderTimer = setTimeout(() => overlay.classList.add('is-active'), ritardo);
    };

    window.addEventListener('pageshow', () => {
        clearTimeout(loaderTimer);
        overlay.classList.remove('is-active');
    });

    document.addEventListener('click', (e) => {
        const link = e.target.closest('a[href]');
        if (!link) return;

        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || link.target === '_blank' || e.ctrlKey || e.metaKey || e.shiftKey) return;

        mostraLoader();
    });

    // Ricerca e filtri (solo su index.php)
    const input = document.getElementById('q');
    if (!input) return;

    const clearBtn = document.getElementById('clear-q');
    const spinner = document.querySelector('.search-spinner');
    const noResults = document.getElementById('no-results');
    const tabs = document.querySelectorAll('.tab');
    const sezioni = [...document.querySelectorAll('.sezione')];
    const items = [...document.querySelectorAll('.item')];

    let categoria = 'tutti';
    let primoMatch = null;
    let spinTimer = null;

    const filtra = () => {
        const query = input.value.toLowerCase().trim();
        clearBtn.hidden = !query;
        primoMatch = null;
        let totVisibili = 0;

        items.forEach((el) => el.classList.remove('first-match'));

        for (const sez of sezioni) {
            if (categoria !== 'tutti' && sez.dataset.tipo !== categoria) {
                sez.hidden = true;
                continue;
            }

            let visibili = 0;
            for (const el of sez.querySelectorAll('.item')) {
                const ok = el.dataset.search.includes(query);
                el.hidden = !ok;
                if (ok) {
                    visibili++;
                    totVisibili++;
                    if (!primoMatch && query) primoMatch = el;
                }
            }

            sez.querySelector('.count').textContent = visibili;
            sez.hidden = visibili === 0;
        }

        primoMatch?.classList.add('first-match');
        noResults.hidden = totVisibili > 0;
    };

    input.addEventListener('input', () => {
        filtra();
        if (spinner) {
            spinner.classList.add('is-visible');
            clearTimeout(spinTimer);
            spinTimer = setTimeout(() => spinner.classList.remove('is-visible'), 350);
        }
    });

    clearBtn.addEventListener('click', () => {
        input.value = '';
        input.focus();
        filtra();
    });

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            tabs.forEach((t) => t.classList.remove('active'));
            tab.classList.add('active');
            categoria = tab.dataset.cat;
            filtra();
        });
    });

    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && primoMatch) {
            e.preventDefault();
            mostraLoader(100);
            location.href = primoMatch.href;
        } else if (e.key === 'Escape' && input.value) {
            input.value = '';
            filtra();
        }
    });
});