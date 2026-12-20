/* Page panier — utilise getCart / saveCart / updateCartCount de js/vinty.js */
function esc(s) { return String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])); }

function renderCart() {
    const cart = getCart(), box = document.getElementById('cartContainer');
    if (!cart.length) {
        box.innerHTML = '<div class="cart-empty"><i class="fa-solid fa-cart-shopping"></i><p>Votre panier est vide.</p>' +
                        '<p style="margin-top:14px"><a class="back-home" href="accueil.php">Découvrir les annonces</a></p></div>';
        updateCartCount(); return;
    }
    let total = 0, html = '<div class="cart-list">';
    cart.forEach(p => {
        const qty = p.qty || 1; total += p.prix * qty;
        const ship = p.livraison ? '<span class="ship"><i class="fa-solid fa-truck-fast"></i> ' + (p.frais > 0 ? 'Livraison ' + Number(p.frais).toLocaleString('fr-FR') + ' DH' : 'Livraison gratuite') + '</span>' : '';
        html += '<div class="cart-item"><img src="' + esc(p.image || 'img/logo_login.jpeg') + '" alt="">' +
            '<div class="cart-item-info"><h3>' + esc(p.nom) + '</h3><p class="price">' + Number(p.prix).toLocaleString('fr-FR') + ' DH</p>' +
            '<p style="font-size:12px;color:var(--text-muted)">' + esc(p.ville || '') + '</p>' + ship + '</div>' +
            '<div class="cart-qty"><button onclick="changeQty(' + (+p.id) + ',-1)">−</button><span>' + qty + '</span><button onclick="changeQty(' + (+p.id) + ',1)">+</button></div>' +
            '<button class="cart-remove" onclick="removeItem(' + (+p.id) + ')" aria-label="Supprimer"><i class="fa-solid fa-trash"></i></button></div>';
    });
    html += '</div><div class="cart-summary"><div class="total">Sous-total : <span>' + total.toLocaleString('fr-FR') + ' DH</span></div>' +
            '<button class="btn-checkout" onclick="checkout()"><i class="fa-solid fa-truck-fast"></i> Choisir la livraison et commander</button></div>';
    box.innerHTML = html; updateCartCount();
}
function changeQty(id, d) {
    const cart = getCart(), it = cart.find(p => p.id === id); if (!it) return;
    it.qty = (it.qty || 1) + d; saveCart(it.qty <= 0 ? cart.filter(p => p.id !== id) : cart);
}
function removeItem(id) { saveCart(getCart().filter(p => p.id !== id)); }

/* Envoie le panier à commande.php (les prix sont recalculés côté serveur) */
function checkout() {
    const f = document.createElement('form'); f.method = 'POST'; f.action = 'commande.php';
    const add = (n, v) => { const i = document.createElement('input'); i.type = 'hidden'; i.name = n; i.value = v; f.appendChild(i); };
    add('csrf', vintyCsrf()); add('cart', JSON.stringify(getCart().map(p => ({ id: p.id, qty: p.qty || 1 }))));
    document.body.appendChild(f); f.submit();
}

window.onCartChange = renderCart;
document.addEventListener('DOMContentLoaded', renderCart);
