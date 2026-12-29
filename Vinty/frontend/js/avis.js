document.addEventListener('DOMContentLoaded', () => {
    const panel = document.getElementById('avis');
    const toggle = document.querySelector('.review-toggle');
    if (!panel || !toggle) return;

    const openPanel = (scroll = false) => {
        panel.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');
        if (scroll) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };

    toggle.addEventListener('click', () => {
        const shouldOpen = panel.hidden;
        panel.hidden = !shouldOpen;
        toggle.setAttribute('aria-expanded', String(shouldOpen));
        if (shouldOpen) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    if (window.location.hash === '#avis') openPanel();

    const choices = [...panel.querySelectorAll('.star-choice')];
    const updateStars = (rating, hover = false) => {
        choices.forEach((choice) => {
            const value = Number(choice.querySelector('input').value);
            choice.classList.toggle(hover ? 'is-hovered' : 'is-selected', value <= rating);
            if (hover) choice.classList.remove('is-selected');
            else choice.classList.remove('is-hovered');
        });
    };

    choices.forEach((choice) => {
        const input = choice.querySelector('input');
        input.addEventListener('change', () => updateStars(Number(input.value)));
        choice.addEventListener('mouseenter', () => updateStars(Number(input.value), true));
        choice.addEventListener('mouseleave', () => {
            const selected = panel.querySelector('.star-choice input:checked');
            updateStars(selected ? Number(selected.value) : 0);
        });
    });

    const photoInput = panel.querySelector('#review-photo');
    const photoName = panel.querySelector('.review-photo-name');
    if (photoInput && photoName) {
        photoInput.addEventListener('change', () => {
            photoName.textContent = photoInput.files.length ? photoInput.files[0].name : 'Aucun fichier choisi';
        });
    }
});
