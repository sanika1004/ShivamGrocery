document.addEventListener("DOMContentLoaded", function () {
  // Check login first
  let user = JSON.parse(localStorage.getItem("user"));

  if (!user) {
    alert("Please login first to continue checkout.");
    window.location.href = "login.html";
    return;
  }

  // Load delivery details
  document.getElementById("dName").innerText = user.name || "Not provided";
  document.getElementById("dPhone").innerText = user.phone || "Not provided";
  document.getElementById("dPincode").innerText = user.pincode || "Not provided";
  document.getElementById("dAddress").innerText = user.address || "Not provided";

  // Load cart total
  let cart = JSON.parse(localStorage.getItem("cart")) || [];
  let total = 0;

  cart.forEach(item => {
    let price = parseFloat(String(item.price).replace(/[^\d.]/g, "")) || 0;
    total += price * item.qty;
  });

  document.getElementById("totalAmount").innerText = total;

  // Payment toggle
  let paymentRadios = document.getElementsByName("payment");
  let qrSection = document.getElementById("qrSection");

  paymentRadios.forEach(radio => {
    radio.addEventListener("change", function () {
      qrSection.style.display = this.value === "qr" ? "block" : "none";
    });
  });

  // Confirm order
  document.getElementById("confirmOrder").addEventListener("click", function () {
    if (cart.length === 0) {
      alert("Cart is empty!");
      return;
    }

    if (!user || (!user.user_id && !user.id)) {
      alert("Please login to place an order.");
      window.location.href = "login.html";
      return;
    }

    // ── Pincode re-validation ────────────────────────────────────────────────
    // The user might have edited their address in this session or on the profile
    // page. Re-check that the saved pincode is still within the delivery zone.
    let pincode = parseInt(user.pincode || 0);
    if (!user.pincode || pincode < 421201 || pincode > 421205) {
      alert("Sorry! We only deliver to pincodes 421201–421205 (Dombivli area).\n\nPlease update your pincode in Edit Details before placing the order.");
      return;
    }
    // ─────────────────────────────────────────────────────────────────────────

    let selectedPayment = document.querySelector('input[name="payment"]:checked').value;

    let orderData = {
      user_id: user.user_id || user.id,
      total_amount: total,
      payment_method: selectedPayment,
      items: cart
    };

    fetch("place_order.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(orderData)
    })
      .then(res => res.json())
      .then(data => {
        if (data.status === "success" || data.success) {
          if (selectedPayment === "qr") {
            alert("Order placed successfully with QR payment! Order ID: " + data.order_id);
          } else {
            alert("Order placed successfully! Pay cash on delivery. Order ID: " + data.order_id);
          }

          // Save locally for UI history page
          let orders = JSON.parse(localStorage.getItem("orders")) || [];
          orders.push({
            order_id: data.order_id,
            date: new Date().toLocaleDateString(),
            payment: selectedPayment,
            total: total,
            items: cart
          });
          localStorage.setItem("orders", JSON.stringify(orders));

          // Clear server-side cart for each item that was synced (has a cart_id)
          let userId = user.user_id || user.id;
          cart.forEach(function (item) {
            if (item.cart_id && userId) {
              fetch("remove_from_cart.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ cart_id: item.cart_id, user_id: userId })
              });
            }
          });

          localStorage.removeItem("cart");
          window.location.href = "index.html";
        } else {
          alert("Checkout failed: " + (data.message || "Unknown error"));
        }
      })
      .catch(err => {
        alert("Network error: " + err.message);
      });
  });
});

// Edit Delivery Details
function editDetails() {
  let user = JSON.parse(localStorage.getItem("user")) || {};

  document.getElementById("detailsView").style.display = "none";
  document.getElementById("detailsEdit").style.display = "block";
  document.getElementById("checkoutEditError").innerText = "";

  document.getElementById("nameInput").value = user.name || "";
  document.getElementById("phoneInput").value = user.phone || "";
  document.getElementById("pincodeInput").value = user.pincode || "";
  document.getElementById("addressInput").value = user.address || "";
}

function saveDetails() {
  let user = JSON.parse(localStorage.getItem("user")) || {};
  let errorEl = document.getElementById("checkoutEditError");

  user.name = document.getElementById("nameInput").value.trim();
  user.phone = document.getElementById("phoneInput").value.trim();
  user.pincode = document.getElementById("pincodeInput").value.trim();
  user.address = document.getElementById("addressInput").value.trim();

  // ── Pincode validation ──────────────────────────────────────────────────
  let pin = parseInt(user.pincode);
  if (!user.pincode || pin < 421201 || pin > 421205) {
    errorEl.innerText = "Delivery only available for pincodes 421201–421205 (Dombivli).";
    return;
  }
  errorEl.innerText = "";
  // ─────────────────────────────────────────────────────────────────────────

  localStorage.setItem("user", JSON.stringify(user));

  document.getElementById("dName").innerText = user.name;
  document.getElementById("dPhone").innerText = user.phone;
  document.getElementById("dPincode").innerText = user.pincode;
  document.getElementById("dAddress").innerText = user.address;

  document.getElementById("detailsView").style.display = "block";
  document.getElementById("detailsEdit").style.display = "none";

  if (!user.user_id) {
    alert("Changes saved locally.");
    return;
  }

  fetch("update_user.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({
      user_id: user.user_id,
      name: user.name,
      email: user.email,
      phone: user.phone,
      address: user.address
    })
  })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        alert("Details updated successfully!");
      } else {
        alert("Failed to update: " + (data.message || "Unknown error."));
      }
    })
    .catch(err => {
      alert("Network error: " + err.message);
    });
}