document.addEventListener('DOMContentLoaded', () => {
    const root = document.documentElement;
    const themeBtn = document.getElementById('theme-toggle');

    const syncTitle = () => {
        if (themeBtn) {
            themeBtn.title = root.dataset.theme === 'dark' ? 'Passa al tema chiaro' : 'Passa al tema scuro';
        }
    };

    syncTitle();

    themeBtn?.addEventListener('click', () => {
        const nuovo = root.dataset.theme === 'dark' ? 'light' : 'dark';
        root.dataset.theme = nuovo;
        localStorage.setItem('tema', nuovo);
        syncTitle();
    });

    matchMedia('(prefers-color-scheme: dark)').addEventListener('change', e => {
        if (!localStorage.getItem('tema')) {
            root.dataset.theme = e.matches ? 'dark' : 'light';
            syncTitle();
        }
    });

    const input = document.getElementById('q');
    const clearBtn = document.getElementById('clear-q');
    const noResults = document.getElementById('no-results');
    const tabs = document.querySelectorAll('.tab');
    const sezioni = [...document.querySelectorAll('.sezione')];
    const items = [...document.querySelectorAll('.item')];

    if (!input) return;

    let categoria = 'tutti';
    let primoMatch = null;

    const filtra = () => {
        const query = input.value.toLowerCase().trim();
        clearBtn.hidden = !query;
        primoMatch = null;
        let totVisibili = 0;

        items.forEach(el => el.classList.remove('first-match'));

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

    input.addEventListener('input', filtra);

    clearBtn.addEventListener('click', () => {
        input.value = '';
        input.focus();
        filtra();
    });

    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            tabs.forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
            categoria = tab.dataset.cat;
            filtra();
        });
    });

    input.addEventListener('keydown', e => {
        if (e.key === 'Enter' && primoMatch) {
            e.preventDefault();
            location.href = primoMatch.href;
        } else if (e.key === 'Escape' && input.value) {
            input.value = '';
            filtra();
        }
    });
});

/* ==========================================================================
   GESTIONE FEEDBACK DI CARICAMENTO (RICERCA E NAVIGAZIONE)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', () => {
    // 1. Crea l'overlay globale una sola volta (funziona sia su index.php che su orario.php)
    const loaderOverlay = document.createElement('div');
    loaderOverlay.className = 'page-loader-overlay';
    loaderOverlay.setAttribute('aria-live', 'polite');
    loaderOverlay.innerHTML = `
        <div class="page-loader-card">
            <div class="page-loader-ring" aria-hidden="true"></div>
            <span>Caricamento orario...</span>
        </div>
    `;
    document.body.appendChild(loaderOverlay);

    let loaderTimeout = null;

    const showPageLoader = (delayMs = 150) => {
        clearTimeout(loaderTimeout);
        loaderTimeout = setTimeout(() => {
            loaderOverlay.classList.add('is-active');
        }, delayMs);
    };

    const hidePageLoader = () => {
        clearTimeout(loaderTimeout);
        loaderOverlay.classList.remove('is-active');
    };

    // Nasconde l'overlay se l'utente torna indietro tramite cache del browser (bfcache)
    window.addEventListener('pageshow', hidePageLoader);

    // 2. Aggancia lo spinner alla barra di ricerca (se presente nella pagina)
    const searchInput = document.querySelector('input[type="search"], input[type="text"]');
    if (searchInput && searchInput.parentElement) {
        const parent = searchInput.parentElement;
        if (getComputedStyle(parent).position === 'static') {
            parent.style.position = 'relative';
        }

        const searchSpinner = document.createElement('span');
        searchSpinner.className = 'search-spinner';
        searchSpinner.setAttribute('aria-hidden', 'true');
        parent.appendChild(searchSpinner);

        let typingTimer = null;
        searchInput.addEventListener('input', () => {
            searchSpinner.classList.add('is-visible');
            clearTimeout(typingTimer);
            typingTimer = setTimeout(() => {
                searchSpinner.classList.remove('is-visible');
            }, 450);
        });

        // Se l'utente preme Invio per aprire direttamente il primo risultato
        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && searchInput.value.trim() !== '') {
                searchSpinner.classList.add('is-visible');
                showPageLoader(120);
            }
        });
    }

    // 3. Attiva l'overlay ritardato al clic sui link interni (schede orario o "Torna alla ricerca")
    document.addEventListener('click', (e) => {
        const link = e.target.closest('a[href]');
        if (!link) return;

        const href = link.getAttribute('href');
        if (
            !href ||
            href.startsWith('#') ||
            href.startsWith('javascript:') ||
            link.target === '_blank' ||
            e.ctrlKey ||
            e.metaKey ||
            e.shiftKey
        ) {
            return;
        }

        showPageLoader(150);
    });
});