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

    // Preferiti (localStorage)
    const FAV_KEY = 'preferiti';
    const leggiPreferiti = () => {
        try {
            const raw = JSON.parse(localStorage.getItem(FAV_KEY) || '[]');
            return Array.isArray(raw)
                ? raw.filter((p) => p && typeof p.url === 'string' && p.url.startsWith('orario.php?') && typeof p.label === 'string')
                : [];
        } catch {
            return [];
        }
    };
    const salvaPreferiti = (lista) => {
        try {
            localStorage.setItem(FAV_KEY, JSON.stringify(lista));
        } catch {
            // Ignora errori quota/modalità privata
        }
    };

    const favBtn = document.getElementById('fav-toggle');
    if (favBtn) {
        const { url, label, tipo } = favBtn.dataset;
        const aggiornaFavBtn = () => {
            const attivo = leggiPreferiti().some((p) => p.url === url);
            favBtn.classList.toggle('is-active', attivo);
            favBtn.setAttribute('aria-pressed', attivo ? 'true' : 'false');
            favBtn.querySelector('.fav-star').innerHTML = attivo ? '&#9733;' : '&#9734;';
            favBtn.querySelector('.fav-text').textContent = attivo ? 'Nei preferiti' : 'Preferito';
            favBtn.title = attivo ? 'Rimuovi dai preferiti' : 'Salva nei preferiti';
        };
        aggiornaFavBtn();
        favBtn.addEventListener('click', () => {
            const lista = leggiPreferiti();
            const idx = lista.findIndex((p) => p.url === url);
            if (idx >= 0) {
                lista.splice(idx, 1);
            } else {
                lista.push({ url, label, tipo: tipo || '' });
            }
            salvaPreferiti(lista);
            aggiornaFavBtn();
        });
    }

    // Evidenzia colonna del giorno corrente nella tabella orario
    const tabellaOrario = document.querySelector('.card-orario table');
    if (tabellaOrario && tabellaOrario.rows.length > 0) {
        const oggi = ['', 'LUN', 'MAR', 'MER', 'GIO', 'VEN', 'SAB'][new Date().getDay()];
        if (oggi) {
            const primaRiga = tabellaOrario.rows[0];
            let colTarget = -1;
            let colCursor = 0;
            for (const cell of primaRiga.cells) {
                const span = Math.max(1, cell.colSpan || 1);
                if (cell.textContent.trim().toUpperCase() === oggi) {
                    colTarget = colCursor;
                    break;
                }
                colCursor += span;
            }
            if (colTarget >= 0) {
                const occupate = [];
                for (let r = 0; r < tabellaOrario.rows.length; r++) {
                    occupate[r] = occupate[r] || [];
                    let c = 0;
                    for (const cell of tabellaOrario.rows[r].cells) {
                        while (occupate[r][c]) c++;
                        const rs = Math.max(1, cell.rowSpan || 1);
                        const cs = Math.max(1, cell.colSpan || 1);
                        for (let dr = 0; dr < rs; dr++) {
                            occupate[r + dr] = occupate[r + dr] || [];
                            for (let dc = 0; dc < cs; dc++) {
                                occupate[r + dr][c + dc] = true;
                            }
                        }
                        if (colTarget >= c && colTarget < c + cs) {
                            cell.classList.add(r === 0 ? 'col-oggi-head' : 'col-oggi');
                        }
                        c += cs;
                    }
                }
            }
        }
    }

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
    const items = [...document.querySelectorAll('.sezione .item')];

    const normalizzaTesto = (val) => val
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .replace(/[\s\-_.'ª]+/g, ' ')
        .trim();
    for (const el of items) {
        const raw = el.dataset.search || '';
        el._sNorm = normalizzaTesto(raw);
        el._sComp = el._sNorm.replace(/ /g, '');
    }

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

    const matchToken = (el, t, singolo) => {
        if (el._sNorm.includes(t)) return true;
        if (singolo && el._sComp.includes(t)) return true;
        const parti = t.match(/[a-z]+|\d+/g);
        if (parti && parti.length > 1 && parti.some((p) => /[a-z]{2,}/.test(p))) {
            return parti.every((p) => el._sNorm.includes(p));
        }
        return false;
    };

    const favBox = document.getElementById('preferiti-box');
    const favGrid = document.getElementById('preferiti-grid');
    const favCount = document.getElementById('preferiti-count');
    const favEmpty = document.getElementById('preferiti-empty');
    const renderPreferiti = () => {
        if (!favBox || !favGrid || !favCount) return;
        const lista = leggiPreferiti();
        favGrid.replaceChildren();
        for (const p of lista) {
            const wrap = document.createElement('div');
            wrap.className = 'fav-item-wrap';

            const link = document.createElement('a');
            link.href = p.url;
            const tipoCls = p.tipo === 'Classe' ? 'tipo-classe' : (p.tipo === 'Docente' ? 'tipo-docente' : 'tipo-aula');
            link.className = `item ${tipoCls}`;
            link.textContent = p.label;
            link._sNorm = normalizzaTesto(`${p.label} ${p.tipo || ''}`);
            link._sComp = link._sNorm.replace(/ /g, '');

            const rem = document.createElement('button');
            rem.type = 'button';
            rem.className = 'fav-remove';
            rem.title = 'Rimuovi dai preferiti';
            rem.setAttribute('aria-label', `Rimuovi ${p.label} dai preferiti`);
            rem.textContent = '×';
            rem.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                salvaPreferiti(leggiPreferiti().filter((x) => x.url !== p.url));
                renderPreferiti();
                filtra();
            });

            wrap.append(link, rem);
            favGrid.appendChild(wrap);
        }
        favCount.textContent = String(lista.length);
    };
    renderPreferiti();
    window.addEventListener('pageshow', () => {
        renderPreferiti();
        if (categoria === 'Preferiti') filtra();
    });

    const filtra = () => {
        const query = normalizzaTesto(input.value);
        const tokens = query ? query.split(' ') : [];
        const singolo = tokens.length === 1;
        clearBtn.hidden = !input.value.trim();
        if (filtriClassi) filtriClassi.hidden = categoria !== 'Classe';
        if (filtriAule) filtriAule.hidden = categoria !== 'Aula';

        primoMatch = null;
        let totVisibili = 0;
        const haFiltriExtra = Object.values(filtriAttivi).some((v) => v !== 'tutti');

        items.forEach((el) => el.classList.remove('first-match'));

        if (categoria === 'Preferiti') {
            for (const sez of sezioni) sez.hidden = true;
            if (favBox) {
                favBox.hidden = false;
                const favWraps = [...favGrid.querySelectorAll('.fav-item-wrap')];
                let visFav = 0;
                for (const wrap of favWraps) {
                    const link = wrap.querySelector('.item');
                    link.classList.remove('first-match');
                    const ok = tokens.length === 0 || tokens.every((t) => matchToken(link, t, singolo));
                    wrap.hidden = !ok;
                    if (ok) {
                        visFav++;
                        totVisibili++;
                        if (!primoMatch && query) primoMatch = link;
                    }
                }
                if (favCount) favCount.textContent = String(visFav);
                if (favEmpty) favEmpty.hidden = favWraps.length > 0;
                noResults.hidden = favWraps.length === 0 || totVisibili > 0;
            }
            primoMatch?.classList.add('first-match');
            return;
        }

        if (favBox) favBox.hidden = true;
        if (favEmpty) favEmpty.hidden = true;

        for (const sez of sezioni) {
            const tipoSez = sez.dataset.tipo;
            if (categoria !== 'tutti' && tipoSez !== categoria) {
                sez.hidden = true;
                continue;
            }

            let visibili = 0;
            for (const el of sez.querySelectorAll('.item')) {
                let ok = tokens.length === 0 || tokens.every((t) => matchToken(el, t, singolo));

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

            // Se si seleziona Laboratori o Palestre (che non hanno piano), resetta il filtro Piano
            if (chiave === 'tipoAula' && chip.dataset.val !== 'tutti' && chip.dataset.val !== 'Aula' && filtriAttivi.piano !== 'tutti') {
                filtriAttivi.piano = 'tutti';
                box.querySelectorAll('[data-filter="piano"]').forEach((c) => {
                    c.classList.toggle('active', c.dataset.val === 'tutti');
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

    if (input.value) {
        filtra();
    }
});