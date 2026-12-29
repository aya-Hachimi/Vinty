/* Page compte : onglets (mémorisés dans l'adresse #favoris…), photo de profil */
(function () {
    const tabs = Array.from(document.querySelectorAll('.tabs button[data-tab]'));
    function show(id) {
        if (!document.getElementById(id)) id = 'infos';
        tabs.forEach(b => b.classList.toggle('active', b.dataset.tab === id));
        document.querySelectorAll('.panel').forEach(p => p.classList.toggle('active', p.id === id));
    }
    tabs.forEach(btn => btn.addEventListener('click', () => { show(btn.dataset.tab); history.replaceState(null, '', '#' + btn.dataset.tab); }));
    if (location.hash) show(location.hash.slice(1));
    window.addEventListener('hashchange', () => show(location.hash.slice(1)));

    const input = document.getElementById('avatarInput'), img = document.getElementById('avatarImg'),
          form = document.getElementById('avatarForm'), btn = document.getElementById('btnPlus');
    if (btn && input) btn.addEventListener('click', () => input.click());
    if (input && form) input.addEventListener('change', () => {
        const f = input.files[0]; if (!f) return;
        const r = new FileReader(); r.onload = ev => { img.src = ev.target.result; }; r.readAsDataURL(f);
        form.submit();
    });
})();
