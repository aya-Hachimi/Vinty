/* Onglets */
document.querySelectorAll('.tabs button[data-tab]').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.tabs button').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
        btn.classList.add('active');
        const p = document.getElementById(btn.dataset.tab);
        if (p) p.classList.add('active');
    });
});

/* Bouton "+" en bas à gauche du cercle : ouvre le sélecteur de fichier */
const input = document.getElementById('avatarInput');
const img   = document.getElementById('avatarImg');
const form  = document.getElementById('avatarForm');
const btn   = document.getElementById('btnPlus');

if (btn && input) {
    btn.addEventListener('click', () => input.click());
}

/* Aperçu + envoi automatique après sélection */
if (input && form) {
    input.addEventListener('change', () => {
        const f = input.files[0];
        if (!f) return;
        const reader = new FileReader();
        reader.onload = ev => { img.src = ev.target.result; };
        reader.readAsDataURL(f);
        form.submit();
    });
});