
document.addEventListener("DOMContentLoaded", function () {

    // Sélection des cartes
    const cartes = document.querySelectorAll(".annonce-card");

    // Animation simple au survol
    cartes.forEach(function (carte) {

        carte.addEventListener("mouseenter", function () {
            carte.style.transform = "translateY(-5px)";
        });

        carte.addEventListener("mouseleave", function () {
            carte.style.transform = "translateY(0)";
        });

    });

});
