/* Page de connexion : aperçu des photos d'identité + mémorisation de l'animation d'ouverture */
(function () {
    // L'animation d'ouverture ne se rejoue pas pendant la même session de navigation
    try { sessionStorage.setItem('vintySplash', '1'); } catch (e) {}

    document.querySelectorAll('input[type="file"][data-preview]').forEach(input => {
        input.addEventListener('change', function () {
            const file = this.files[0];
            if (!file) return;
            const img = document.getElementById(this.dataset.preview);
            if (!img) return;
            const reader = new FileReader();
            reader.onload = e => { img.src = e.target.result; img.style.display = 'block'; };
            reader.readAsDataURL(file);
        });
    });
})();
