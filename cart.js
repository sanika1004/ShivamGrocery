// Auto-sanitize: strips rupee symbol, /kg, spaces etc. from any price in localStorage
function sanitizeCart() {
    var cart = JSON.parse(localStorage.getItem("cart")) || [];
    var changed = false;
    cart = cart.map(function (item) {
        var clean = String(item.price).replace(/[^\d.]/g, "").trim();
        if (clean !== String(item.price)) changed = true;
        return { name: item.name, price: clean, image: item.image, qty: item.qty, product_id: item.product_id, cart_id: item.cart_id };
    });
    if (changed) localStorage.setItem("cart", JSON.stringify(cart));
    return cart;
}

// Load cart from localStorage and display
function loadCart() {
    var cart = sanitizeCart();
    var cartContainer = document.getElementById("cartItems");
    var totalPrice = document.getElementById("totalPrice");
    var checkoutBox = document.querySelector(".checkout-container");

    cartContainer.innerHTML = "";
    var total = 0;

    if (cart.length === 0) {
        cartContainer.innerHTML = "<p class='empty-cart'>Your cart is empty</p>";
        totalPrice.innerText = "";
        if (checkoutBox) checkoutBox.style.display = "none";
        return;
    }

    if (checkoutBox) checkoutBox.style.display = "block";

    cart.forEach(function (item, index) {
        // price is now guaranteed to be a plain number string like "40"
        var priceNum = parseFloat(item.price) || 0;

        var div = document.createElement("div");
        div.classList.add("cart-item");

        div.innerHTML =
            '<img src="' + item.image + '">' +
            '<div class="cart-details">' +
            '<p><b>' + item.name + '</b></p>' +
            '<p>\u20b9' + priceNum + '</p>' +
            '<div class="cart-actions">' +
            '<span class="qty-label">Qty:</span>' +
            '<button onclick="decreaseQty(' + index + ')">\u2212</button>' +
            '<span class="qty-number">' + item.qty + '</span>' +
            '<button onclick="increaseQty(' + index + ')">+</button>' +
            '<button class="remove-btn" onclick="removeItem(' + index + ')">Remove</button>' +
            '</div>' +
            '</div>';

        cartContainer.appendChild(div);
        total += priceNum * item.qty;
    });

    totalPrice.innerText = "Total: \u20b9" + total;
}

// Increase quantity
function increaseQty(index) {
    var cart = JSON.parse(localStorage.getItem("cart")) || [];
    cart[index].qty += 1;
    localStorage.setItem("cart", JSON.stringify(cart));
    loadCart();
    syncCartUpdate(cart[index]);
}

// Decrease quantity
function decreaseQty(index) {
    var cart = JSON.parse(localStorage.getItem("cart")) || [];
    if (cart[index].qty > 1) {
        cart[index].qty -= 1;
        localStorage.setItem("cart", JSON.stringify(cart));
        loadCart();
        syncCartUpdate(cart[index]);
    } else {
        removeItem(index);
    }
}

// Remove item from cart
function removeItem(index) {
    var cart = JSON.parse(localStorage.getItem("cart")) || [];
    syncCartRemove(cart[index]);
    cart.splice(index, 1);
    localStorage.setItem("cart", JSON.stringify(cart));
    loadCart();
}

// Go to checkout
function goToCheckout() {
    window.location.href = "checkout.html";
}

// Initialize cart on page load
var currentUserId = null;

document.addEventListener("DOMContentLoaded", function () {
    var userStr = localStorage.getItem("user");
    if (userStr) {
        var user = JSON.parse(userStr);
        if (user && user.user_id !== undefined) {
            currentUserId = user.user_id;
        }
    }

    loadCart();

    if (currentUserId !== null) {
        loadCartFromServer();
    }
});

// Load cart from server
function loadCartFromServer() {
    if (currentUserId === null) return;

    fetch("get_cart.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ user_id: currentUserId })
    })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (data.status === "success" && data.cart && data.cart.length > 0) {
                var serverCart = data.cart;
                var localCart = JSON.parse(localStorage.getItem("cart")) || [];

                serverCart.forEach(function (serverItem) {
                    var localItem = localCart.find(function (i) { return i.product_id == serverItem.product_id; });
                    if (localItem) {
                        localItem.qty = Math.max(localItem.qty, serverItem.quantity);
                        localItem.cart_id = serverItem.cart_id;
                    } else {
                        localCart.push({
                            product_id: serverItem.product_id,
                            qty: serverItem.quantity,
                            cart_id: serverItem.cart_id,
                            image: serverItem.image,
                            name: serverItem.name,
                            price: String(serverItem.price).replace(/[^\d.]/g, "")
                        });
                    }
                });

                localStorage.setItem("cart", JSON.stringify(localCart));
                loadCart();
            }
        })
        .catch(function () {
            // Silent fail - use localStorage cart
        });
}

// Sync cart update to server
function syncCartUpdate(item) {
    if (currentUserId === null || !item || !item.product_id) return;

    if (item.cart_id) {
        fetch("update_cart.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            // Include user_id for ownership validation on the server
            body: JSON.stringify({ cart_id: item.cart_id, quantity: item.qty, user_id: currentUserId })
        })
            .then(function (res) { return res.json(); })
            .then(function () { });
    } else {
        fetch("add_to_cart.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ user_id: currentUserId, product_id: item.product_id, quantity: item.qty })
        })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                // Update local cart_id from server response
                if (data.status === "success" && data.cart_id) {
                    var cart = JSON.parse(localStorage.getItem("cart")) || [];
                    var localItem = cart.find(function (i) { return i.product_id == item.product_id; });
                    if (localItem) {
                        localItem.cart_id = data.cart_id;
                        localStorage.setItem("cart", JSON.stringify(cart));
                    }
                }
            });
    }
}

// Sync cart remove to server
function syncCartRemove(item) {
    if (currentUserId === null || !item || !item.cart_id) return;

    fetch("remove_from_cart.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        // Include user_id for ownership validation on the server
        body: JSON.stringify({ cart_id: item.cart_id, user_id: currentUserId })
    })
        .then(function (res) { return res.json(); })
        .then(function () { });
}

// Add to cart from button (used in product cards)
function addToCartFromButton(card) {
    var productId = card.dataset.productId;
    if (!productId) {
        alert("Product ID missing. Cannot add to cart.");
        return;
    }

    var name = card.querySelector("p:nth-child(2)").innerText;
    var price = card.querySelector("p:nth-child(3)").innerText;
    var image = card.querySelector("img").src;

    addToCart(productId, name, price, image, 1);
}