/* ============================================================
   VINTY — JavaScript commun à toutes les pages
   panier • thème • transitions • favoris • catégories • villes
   compte (onglets, photo) • login (aperçu) • appel entrant
   ============================================================ */

/* ---------- PANIER (stocké dans le navigateur) ---------- */
const CART_KEY = 'vinty_cart';
function getCart() { try { return JSON.parse(localStorage.getItem(CART_KEY)) || []; } catch (e) { return []; } }
function saveCart(cart) { localStorage.setItem(CART_KEY, JSON.stringify(cart)); updateCartCount(); if (window.onCartChange) window.onCartChange(); }
function addToCart(p) {
    const cart = getCart(), ex = cart.find(x => x.id === p.id);
    if (ex) ex.qty = (ex.qty || 1) + 1; else cart.push({ ...p, qty: 1 });
    saveCart(cart);
}
function updateCartCount() {
    const n = getCart().reduce((s, p) => s + (p.qty || 1), 0);
    document.querySelectorAll('#cartCount').forEach(el => { el.textContent = n; el.dataset.empty = n === 0 ? 'true' : 'false'; });
}

(function () {
    'use strict';
    const $  = (s, r = document) => r.querySelector(s);
    const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
    const csrf = () => ($('meta[name="csrf"]') || {}).content || '';
    window.vintyCsrf = csrf;

    /* ---------- Notification ---------- */
    function toast(msg) {
        const t = $('#toast'); if (!t) return;
        t.textContent = msg; t.classList.add('show');
        clearTimeout(toast._t); toast._t = setTimeout(() => t.classList.remove('show'), 2400);
    }
    window.vintyToast = toast;

    /* ---------- Mode sombre / clair ---------- */
    function syncThemeIcons() {
        const dark = document.documentElement.getAttribute('data-theme') === 'dark';
        $$('[data-theme-toggle] i').forEach(i => { i.className = dark ? 'fa-solid fa-sun' : 'fa-solid fa-moon'; });
    }
    document.addEventListener('click', e => {
        const b = e.target.closest('[data-theme-toggle]'); if (!b) return;
        const next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        try { localStorage.setItem('vinty_theme', next); } catch (err) {}
        syncThemeIcons(); b.classList.add('spin'); setTimeout(() => b.classList.remove('spin'), 500);
    });
    syncThemeIcons();

    /* ---------- Transition entre les pages ---------- */
    document.addEventListener('click', e => {
        const a = e.target.closest('a[href]');
        if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        if (a.target === '_blank' || a.hasAttribute('download') || a.dataset.noTransition !== undefined) return;
        const url = new URL(a.href, location.href);
        if (url.origin !== location.origin || (url.pathname === location.pathname && url.search === location.search && url.hash)) return;
        if (!/^https?:$/.test(url.protocol) || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        e.preventDefault();
        document.body.classList.add('page-leave');
        setTimeout(() => { location.href = a.href; }, 220);
    });
    window.addEventListener('pageshow', e => { if (e.persisted) document.body.classList.remove('page-leave'); });

    /* ---------- Barre de progression du défilement ---------- */
    const bar = document.createElement('div'); bar.className = 'scroll-progress'; document.body.appendChild(bar);
    addEventListener('scroll', () => {
        const h = document.documentElement; const max = h.scrollHeight - h.clientHeight;
        bar.style.width = max > 0 ? (h.scrollTop / max * 100) + '%' : '0';
    }, { passive: true });

    /* ---------- Apparition des cartes + halo qui suit la souris ---------- */
    const io = 'IntersectionObserver' in window ? new IntersectionObserver(entries => {
        entries.forEach(en => { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
    }, { threshold: .06 }) : null;
    $$('.reveal').forEach((el, i) => { el.style.transitionDelay = Math.min(i % 10, 8) * 55 + 'ms'; io ? io.observe(el) : el.classList.add('in'); });
    document.addEventListener('pointermove', e => {
        const c = e.target.closest && e.target.closest('.annonce-card, .product-card, .category-card, .category-card-neuf, .cat-card-occasion');
        if (!c) return; const r = c.getBoundingClientRect();
        c.style.setProperty('--mx', (e.clientX - r.left) + 'px'); c.style.setProperty('--my', (e.clientY - r.top) + 'px');
    });

    /* ---------- Menu des langues ---------- */
    const langBtn = $('#langBtn'), langList = $('#langList');
    if (langBtn && langList) {
        langBtn.addEventListener('click', e => { e.stopPropagation(); langList.classList.toggle('open'); });
        document.addEventListener('click', () => langList.classList.remove('open'));
    }

    /* ---------- Favoris (♥) / Enregistrées : en base de données ---------- */
    document.addEventListener('click', async e => {
        const btn = e.target.closest('.fav-btn[data-id]'); if (!btn) return;
        e.preventDefault(); e.stopPropagation();
        const type = btn.dataset.type || 'favori', fd = new FormData();
        fd.append('id', btn.dataset.id); fd.append('type', type);
        try {
            const d = await (await fetch('favori.php', { method: 'POST', body: fd, headers: { 'X-CSRF': csrf() } })).json();
            if (d.login) { location.href = 'login.php'; return; }
            if (!d.ok) { toast('Erreur, réessaie.'); return; }
            $$('.fav-btn[data-id="' + btn.dataset.id + '"]').forEach(b => {
                if ((b.dataset.type || 'favori') !== type) return;
                b.classList.toggle('active', d.active);
                if (b.classList.contains('fav-detail')) b.classList.toggle('on', d.active); else b.textContent = d.active ? '♥' : '♡';
                b.classList.remove('pop'); void b.offsetWidth; b.classList.add('pop');
            });
            toast(d.active ? (type === 'enregistree' ? 'Annonce enregistrée' : 'Ajoutée aux favoris') : 'Annonce retirée');
        } catch (err) { toast('Connexion impossible.'); }
    });

    /* ---------- Ajouter au panier ---------- */
    document.addEventListener('click', e => {
        const btn = e.target.closest('.btn-add-cart, [data-add-cart]'); if (!btn) return;
        e.preventDefault(); e.stopPropagation();
        const d = btn.dataset;
        addToCart({ id: +d.id, nom: d.nom, prix: +d.prix, image: d.image, ville: d.ville, seller: +d.seller || 0, livraison: +d.livraison || 0, frais: +d.frais || 0 });
        toast('Ajouté au panier'); btn.classList.add('done'); setTimeout(() => btn.classList.remove('done'), 1200);
    });

    /* ---------- Sidebar des catégories (données venant de la base) ---------- */
    const V = window.VINTY || { cats: [], i18n: {} };
    const sidebar = $('#categorySidebar'), overlay = $('#sidebarOverlay'), content = $('#sidebarContent'), title = $('#sidebarTitle'),
          openBtn = $('#openSidebarBtn'), closeBtn = $('#closeSidebarBtn'), label = $('#selectedCategoryText'), hidden = $('#categoryInput');
    if (sidebar && openBtn) {
        const open = () => { sidebar.classList.add('open'); overlay.classList.add('active'); renderMain(); };
        const close = () => { sidebar.classList.remove('open'); overlay.classList.remove('active'); };
        const choose = (id, text) => { hidden.value = id || ''; label.textContent = text || V.i18n.all; label.classList.toggle('is-set', !!id); close(); };
        const item = (html, cls, fn) => { const li = document.createElement('li'); li.className = 'sidebar-item ' + (cls || ''); li.innerHTML = html; li.addEventListener('click', fn); return li; };
        function renderMain() {
            title.textContent = V.i18n.categories; content.innerHTML = '';
            const ul = document.createElement('ul'); ul.className = 'sidebar-list';
            ul.appendChild(item('<span>' + V.i18n.all + '</span><i class="fa-solid fa-xmark"></i>', 'is-all', () => choose('', '')));
            V.cats.forEach(c => {
                const li = item('<span></span><i class="fa-solid fa-chevron-right"></i>', '', () => c.children.length ? renderSub(c) : choose(c.id, c.nom));
                li.firstChild.textContent = c.nom; ul.appendChild(li);
            });
            content.appendChild(ul);
        }
        function renderSub(c) {
            title.textContent = c.nom; content.innerHTML = '';
            const back = document.createElement('button'); back.type = 'button'; back.className = 'back-btn';
            back.innerHTML = '<i class="fa-solid fa-arrow-left"></i> ' + V.i18n.back; back.addEventListener('click', renderMain); content.appendChild(back);
            const ul = document.createElement('ul'); ul.className = 'sidebar-list';
            const all = item('<span></span>', 'is-all', () => choose(c.id, c.nom)); all.firstChild.textContent = V.i18n.allIn + ' ' + c.nom; ul.appendChild(all);
            c.children.forEach(s => {
                const li = item('<span><i class="fa-solid fa-tag" style="color:var(--text-muted);margin-inline-end:10px"></i><b style="font-weight:600"></b></span>', '', () => choose(s.id, c.nom + ' > ' + s.nom));
                li.querySelector('b').textContent = s.nom; ul.appendChild(li);
            });
            content.appendChild(ul);
        }
        openBtn.addEventListener('click', open);
        openBtn.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(); } });
        closeBtn.addEventListener('click', close); overlay.addEventListener('click', close);
        document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
    }

    /* ---------- Villes (API si elle existe, sinon liste intégrée) ---------- */
    const cityInput = $('#cityInput'), cityList = $('#cityList');
    if (cityInput && cityList) {
        let cities = ['Agadir','Al Hoceïma','Asilah','Azrou','Beni Mellal','Berkane','Berrechid','Bouznika','Casablanca','Chefchaouen','Dakhla','El Jadida','Errachidia','Essaouira','Fès','Fnideq','Guelmim','Ifrane','Inezgane','Kénitra','Khémisset','Khouribga','Ksar el-Kébir','Laâyoune','Larache','Marrakech','Martil','Meknès','Mohammédia','Nador','Ouarzazate','Oujda','Rabat','Safi','Salé','Settat','Sidi Kacem','Sidi Slimane','Tan-Tan','Tanger','Taounate','Taroudant','Taza','Témara','Tétouan','Tiznit','Youssoufia'];
        fetch('backend/API/cities-api.php').then(r => r.ok ? r.json() : Promise.reject()).then(d => {
            const list = (Array.isArray(d) ? d : d.cities || d.data || []).map(c => typeof c === 'string' ? c : c.name || c.city || c.nom).filter(Boolean);
            if (list.length) cities = list;
        }).catch(() => {});
        const show = s => {
            cityList.innerHTML = '';
            const f = cities.filter(c => c.toLowerCase().includes((s || '').toLowerCase()));
            if (!f.length) cityList.innerHTML = '<p class="city-msg">' + (V.i18n.noCity || '') + '</p>';
            f.forEach(c => { const o = document.createElement('div'); o.className = 'city-option'; o.textContent = c;
                o.addEventListener('click', () => { cityInput.value = c; cityList.classList.remove('show'); }); cityList.appendChild(o); });
            cityList.classList.add('show');
        };
        cityInput.addEventListener('focus', () => show(cityInput.value)); cityInput.addEventListener('input', () => show(cityInput.value));
        document.addEventListener('click', e => { if (!e.target.closest('.city-container')) cityList.classList.remove('show'); });
    }

    /* ---------- Page compte : onglets, photo de profil, changement de photo d'annonce ---------- */
    const tabs = $$('.tabs button[data-tab]');
    if (tabs.length) {
        const show = id => { if (!document.getElementById(id)) id = 'infos';
            tabs.forEach(b => b.classList.toggle('active', b.dataset.tab === id)); $$('.panel').forEach(p => p.classList.toggle('active', p.id === id)); };
        tabs.forEach(b => b.addEventListener('click', () => { show(b.dataset.tab); history.replaceState(null, '', '#' + b.dataset.tab); }));
        if (location.hash) show(location.hash.slice(1));
        addEventListener('hashchange', () => show(location.hash.slice(1)));
    }
    const avIn = $('#avatarInput'), avForm = $('#avatarForm');
    if ($('#btnPlus') && avIn) $('#btnPlus').addEventListener('click', () => avIn.click());
    if (avIn && avForm) avIn.addEventListener('change', () => {
        const f = avIn.files[0]; if (!f) return;
        const r = new FileReader(); r.onload = ev => { $('#avatarImg').src = ev.target.result; }; r.readAsDataURL(f); avForm.submit();
    });
    $$('.photo-edit').forEach(btn => btn.addEventListener('click', e => { e.preventDefault(); e.stopPropagation(); btn.parentElement.querySelector('input[type=file]').click(); }));
    $$('.photo-input').forEach(inp => inp.addEventListener('change', () => { if (inp.files[0]) inp.form.submit(); }));

    /* ---------- Page login : aperçu des photos + mémorisation de l'animation d'ouverture ---------- */
    if ($('.login-page')) {
        try { sessionStorage.setItem('vintySplash', '1'); } catch (e) {}
        $$('input[type="file"][data-preview]').forEach(input => input.addEventListener('change', function () {
            const file = this.files[0], img = document.getElementById(this.dataset.preview); if (!file || !img) return;
            const r = new FileReader(); r.onload = ev => { img.src = ev.target.result; img.style.display = 'block'; }; r.readAsDataURL(file);
        }));
    }

    /* ---------- Appel vocal entrant + pastille de messages (toutes les pages sauf messages.php) ---------- */
    if (!document.body.classList.contains('messages-page') && !$('.login-page')) {
        let banner = null;
        async function checkIncoming() {
            if (document.hidden) return;
            try {
                const d = await (await fetch('call_api.php?action=incoming', { cache: 'no-store' })).json();
                const badge = $('#msgBadge'); if (badge) { badge.textContent = d.unread || 0; badge.hidden = !d.unread; }
                if (d.call) {
                    if (!banner) { banner = document.createElement('div'); banner.className = 'call-banner'; document.body.appendChild(banner); }
                    banner.innerHTML = '<i class="fa-solid fa-phone ph"></i><div><b></b><br><small>Appel vocal entrant…</small></div><a href="messages.php?contact=' + d.call.conv + '&answer=' + d.call.id + '">Répondre</a>';
                    banner.querySelector('b').textContent = d.call.name; requestAnimationFrame(() => banner.classList.add('show'));
                } else if (banner) { banner.classList.remove('show'); }
            } catch (e) {}
        }
        if ($('.navbar')) { checkIncoming(); setInterval(checkIncoming, 4000); }
    }

    updateCartCount();
})();
