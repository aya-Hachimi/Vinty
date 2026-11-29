/* ============================================================
   VINTY NEUF - Interactions front
   ============================================================ */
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
    /* 1. FAVORIS */
    document.querySelectorAll('.fav-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            btn.classList.toggle('active');
            btn.textContent = btn.classList.contains('active') ? '♥' : '♡';
        });
    });

    /* 2. FILTRES */
    const cards     = Array.from(document.querySelectorAll('.product-card'));
    const countEl   = document.getElementById('products-count');
    const noResults = document.getElementById('no-results');

    const fCategory = document.getElementById('filter-category');
    const fPriceMin = document.getElementById('filter-price-min');
    const fPriceMax = document.getElementById('filter-price-max');
    const fCity     = document.getElementById('filter-city');
    const fBrand    = document.getElementById('filter-brand');
    const fNew      = document.getElementById('filter-new');
    const resetBtn  = document.getElementById('reset-filters');

    function applyFilters() {
        const cat   = fCategory.value.trim();
        const pMin  = fPriceMin.value ? parseFloat(fPriceMin.value) : null;
        const pMax  = fPriceMax.value ? parseFloat(fPriceMax.value) : null;
        const city  = fCity.value.trim();
        const brand = fBrand.value.trim();
        const onlyNew = fNew.checked;

        let visible = 0;
        cards.forEach(card => {
            const okCat   = !cat   || card.dataset.category === cat;
            const okPrice = (pMin === null || parseFloat(card.dataset.price) >= pMin)
                         && (pMax === null || parseFloat(card.dataset.price) <= pMax);
            const okCity  = !city  || card.dataset.city === city;
            const okBrand = !brand || card.dataset.brand === brand;
            const okNew   = !onlyNew || card.dataset.new === '1';

            if (okCat && okPrice && okCity && okBrand && okNew) {
                card.style.display = '';
                visible++;
            } else {
                card.style.display = 'none';
            }
        });

        countEl.textContent = visible + ' produit' + (visible > 1 ? 's' : '');
        noResults.style.display = visible === 0 ? 'block' : 'none';
    }

    [fCategory, fPriceMin, fPriceMax, fCity, fBrand, fNew].forEach(el => {
        el && el.addEventListener('input', applyFilters);
        el && el.addEventListener('change', applyFilters);
    });

    resetBtn && resetBtn.addEventListener('click', () => {
        fCategory.value = '';
        fPriceMin.value = '';
        fPriceMax.value = '';
        fCity.value = '';
        fBrand.value = '';
        fNew.checked = false;
        applyFilters();
    });

    /* 3. CLIQUER UNE CATÉGORIE PRÉ-FILTRE */
    document.querySelectorAll('.category-card-neuf').forEach(card => {
        card.addEventListener('click', (e) => {
            e.preventDefault();
            fCategory.value = card.dataset.category;
            applyFilters();
            document.getElementById('produits').scrollIntoView({ behavior: 'smooth' });
        });
    });

    /* 4. INIT */
    applyFilters();
});