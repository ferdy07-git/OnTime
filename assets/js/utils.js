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