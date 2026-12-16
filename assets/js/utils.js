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
    const filtriClassi = document.getElementById('filtri-classi');
    const filtriAule = document.getElementById('filtri-aule');
    const tabs = document.querySelectorAll('.tab');
    const sezioni = [...document.querySelectorAll('.sezione')];
    const sottogruppi = [...document.querySelectorAll('.sottogruppo')];
    const items = [...document.querySelectorAll('.item')];

    let categoria = 'tutti';
    const filtriAttivi = { anno: 'tutti', gruppo: 'tutti', tipoAula: 'tutti', piano: 'tutti' };
    let primoMatch = null;
    let spinTimer = null;

    const resetFiltriExtra = () => {
        Object.keys(filtriAttivi).forEach((k) => { filtriAttivi[k] = 'tutti'; });
        document.querySelectorAll('.filtri-extra .chip').forEach((c) => {
            c.classList.toggle('active', c.dataset.val === 'tutti');
        });
    };

    const filtra = () => {
        const query = input.value.toLowerCase().trim();
        clearBtn.hidden = !query;
        if (filtriClassi) filtriClassi.hidden = categoria !== 'Classe';
        if (filtriAule) filtriAule.hidden = categoria !== 'Aula';

        primoMatch = null;
        let totVisibili = 0;
        const haFiltriExtra = Object.values(filtriAttivi).some((v) => v !== 'tutti');

        items.forEach((el) => el.classList.remove('first-match'));

        for (const sez of sezioni) {
            const tipoSez = sez.dataset.tipo;
            if (categoria !== 'tutti' && tipoSez !== categoria) {
                sez.hidden = true;
                continue;
            }

            let visibili = 0;
            for (const el of sez.querySelectorAll('.item')) {
                let ok = el.dataset.search.includes(query);

                if (ok && tipoSez === 'Classe') {
                    ok = (filtriAttivi.anno === 'tutti' || el.dataset.anno === filtriAttivi.anno)
                      && (filtriAttivi.gruppo === 'tutti' || el.dataset.gruppo === filtriAttivi.gruppo);
                } else if (ok && tipoSez === 'Aula') {
                    ok = (filtriAttivi.tipoAula === 'tutti' || el.dataset.tipoAula === filtriAttivi.tipoAula)
                      && (filtriAttivi.piano === 'tutti' || el.dataset.piano === filtriAttivi.piano);
                }

                el.hidden = !ok;
                if (ok) {
                    visibili++;
                    totVisibili++;
                    if (!primoMatch && (query || haFiltriExtra)) {
                        primoMatch = el;
                    }
                }
            }

            sez.querySelector('.count').textContent = visibili;
            sez.hidden = visibili === 0;
        }

        for (const sub of sottogruppi) {
            const countSub = sub.querySelectorAll('.item:not([hidden])').length;
            sub.querySelector('.sub-count').textContent = countSub;
            sub.hidden = countSub === 0;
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
            resetFiltriExtra();
            filtra();
        });
    });

    document.querySelectorAll('.filtri-extra').forEach((box) => {
        box.addEventListener('click', (e) => {
            const chip = e.target.closest('.chip');
            if (!chip) return;

            const chiave = chip.dataset.filter;
            filtriAttivi[chiave] = chip.dataset.val;
            box.querySelectorAll(`[data-filter="${chiave}"]`).forEach((c) => c.classList.remove('active'));
            chip.classList.add('active');

            // Se si seleziona un piano specifico, imposta automaticamente tipologia "Aule" (o resetta se era su Laboratori/Palestre)
            if (chiave === 'piano' && chip.dataset.val !== 'tutti' && filtriAttivi.tipoAula !== 'tutti' && filtriAttivi.tipoAula !== 'Aula') {
                filtriAttivi.tipoAula = 'Aula';
                box.querySelectorAll('[data-filter="tipoAula"]').forEach((c) => {
                    c.classList.toggle('active', c.dataset.val === 'Aula');
                });
            }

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