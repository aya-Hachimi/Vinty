/* VINTY OCCASION - interactions */
document.addEventListener('DOMContentLoaded', () => {
        /* ---- Chargement des villes depuis api/cities-api.php ---- */
async function loadVilles() {
    try {
        const res = await fetch('api/cities-api.php');
        const data = await res.json();
        const villes = Array.isArray(data)
            ? data.map(v => typeof v === 'string' ? v : (v.nom || v.name || v.ville))
                   .filter(Boolean)
            : [];

        const select = document.getElementById('filter-city');
        if (!select) return;

        select.innerHTML = '<option value="">Toutes les villes</option>';
        villes.forEach(v => {
            const opt = document.createElement('option');
            opt.value = v;
            opt.textContent = v;
            select.appendChild(opt);
        });
    } catch (err) {
        console.warn('Erreur chargement villes :', err);
    }
}
loadVilles();
    /* Favoris */
    document.querySelectorAll('.fav-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault(); e.stopPropagation();
            btn.classList.toggle('active');
            btn.textContent = btn.classList.contains('active') ? '♥' : '♡';
        });
    });

    /* Filtres */
    const cards     = Array.from(document.querySelectorAll('.product-card'));
    const countEl   = document.getElementById('products-count');
    const noResults = document.getElementById('no-results');

    const fCat    = document.getElementById('filter-category');
    const fCity   = document.getElementById('filter-city');
    const fMin    = document.getElementById('filter-price-min');
    const fMax    = document.getElementById('filter-price-max');
    const fEtat   = document.getElementById('filter-etat');
    const fVend   = document.getElementById('filter-vendeur');
    const reset   = document.getElementById('reset-filters');

    function applyFilters() {
        const cat = fCat.value.trim();
        const city = fCity.value.trim();
        const pMin = fMin.value ? parseFloat(fMin.value) : null;
        const pMax = fMax.value ? parseFloat(fMax.value) : null;
        const etat = fEtat.value.trim();
        const vend = fVend.value.trim();

        let visible = 0;
        cards.forEach(card => {
            const ok =
                (!cat  || card.dataset.category === cat) &&
                (!city || card.dataset.city === city) &&
                (!etat || card.dataset.etat === etat) &&
                (!vend || card.dataset.vendeur === vend) &&
                (pMin === null || parseFloat(card.dataset.price) >= pMin) &&
                (pMax === null || parseFloat(card.dataset.price) <= pMax);
            card.style.display = ok ? '' : 'none';
            if (ok) visible++;
        });
        countEl.textContent = visible + ' produit' + (visible > 1 ? 's' : '');
        noResults.style.display = visible === 0 ? 'block' : 'none';
    }

    [fCat, fCity, fMin, fMax, fEtat, fVend].forEach(el => {
        el && el.addEventListener('input', applyFilters);
        el && el.addEventListener('change', applyFilters);
    });

    reset && reset.addEventListener('click', () => {
        fCat.value = ''; fCity.value = '';
        fMin.value = ''; fMax.value = '';
        fEtat.value = ''; fVend.value = '';
        applyFilters();
    });

    document.querySelectorAll('.cat-card-occasion').forEach(card => {
        card.addEventListener('click', (e) => {
            e.preventDefault();
            fCat.value = card.dataset.category;
            applyFilters();
            document.getElementById('produits').scrollIntoView({ behavior: 'smooth' });
        });
    });

    applyFilters();
});