const searchBox = document.getElementById("searchBar");
const searchResultsContainer = document.getElementById("searchResults");

let masterProducts = [];

// Fetch products from database instead of DOM
function loadProductsFromDB() {
  fetch("get_products.php")
    .then(res => res.json())
    .then(data => {
      if (data.status === "success") {
        masterProducts = data.products;
        // Optionally, we could clear index.html hardcoded products here,
        // but for now, we will just use this data for search/category filters.
        // Let's actually replace the entire UI dynamically if we want a full connection.
        renderAllProducts(masterProducts);
      }
    })
    .catch(err => console.error("Error loading products", err));
}

document.addEventListener("DOMContentLoaded", function () {
  loadProductsFromDB();
});

// Render products dynamically
function renderAllProducts(list) {
  // Hide all static product sections on the homepage since we're dynamic now
  document.querySelectorAll(".products").forEach(p => {
    if (p.id !== "searchResults") {
      p.style.display = "none";
    }
  });

  const mainContainer = document.createElement("div");
  mainContainer.className = "products";
  mainContainer.id = "dynamicProductsContainer";
  mainContainer.style.display = "grid";

  searchResultsContainer.style.display = "none";

  // If there's already a dynamic container, clear it
  const existingDynamic = document.getElementById("dynamicProductsContainer");
  if (existingDynamic) existingDynamic.remove();

  list.forEach(item => {
    const card = buildProductCard(item);
    mainContainer.appendChild(card);
  });

  // Insert before the search results container
  searchResultsContainer.parentNode.insertBefore(mainContainer, searchResultsContainer);
}

function buildProductCard(item) {
  const card = document.createElement("div");
  card.className = "card";
  card.dataset.name = item.name.toLowerCase();
  card.dataset.category = item.category.toLowerCase();

  card.innerHTML = `
    <img src="${item.image_url}" onerror="this.src='images/apple.jpeg'">
    <p>${item.name}</p>
    <p>₹${item.price}${item.unit ? '/' + item.unit : ''}</p>
  `;

  const button = document.createElement("button");
  if (parseInt(item.stock_quantity) <= 0) {
    button.disabled = true;
    button.textContent = "Out of Stock";
  } else {
    button.disabled = false;
    button.textContent = "Add to Cart";
    // We pass the raw item price directly so our cart parses only numbers
    button.onclick = () => addToCartDynamic(item);
  }

  card.appendChild(button);
  return card;
}

// Custom addToCart for dynamic elements – stores product_id for server-sync
function addToCartDynamic(item) {
  let price = String(item.price).replace(/[^\d.]/g, "").trim();
  let cart = JSON.parse(localStorage.getItem("cart")) || [];

  let existing = cart.find(c => c.product_id == item.product_id);
  if (existing) {
    existing.qty += 1;
  } else {
    cart.push({
      product_id: item.product_id,
      name: item.name,
      price: price,
      image: item.image_url,
      qty: 1
    });
  }

  localStorage.setItem("cart", JSON.stringify(cart));
  alert(item.name + " added to cart!");
  // Update badge if function exists in index.html
  if (typeof updateCartBadge === "function") updateCartBadge();
}

// SEARCH
searchBox.addEventListener("keyup", function () {
  const value = this.value.toLowerCase().trim();
  if (value === "") {
    showHome();
    return;
  }

  if (masterProducts.length > 0) {
    // DB products loaded – search them
    const filtered = masterProducts.filter(c => c.name.toLowerCase().includes(value));
    showResults(filtered);
  } else {
    // Fallback: search static HTML cards by data-name
    const allCards = [...document.querySelectorAll("#allProducts .card, .products:not(#searchResults) .card")];
    const matching = allCards.filter(card => (card.dataset.name || "").includes(value));
    showStaticResults(matching);
  }
});

// CATEGORY
function filterCategory(cat) {
  // Highlight active category button
  document.querySelectorAll(".cat-item").forEach(el => el.classList.remove("active"));
  const clicked = [...document.querySelectorAll(".cat-item")].find(el =>
    el.getAttribute("onclick") === `filterCategory('${cat}')`
  );
  if (clicked) clicked.classList.add("active");

  if (masterProducts.length > 0) {
    // DB products loaded – filter from them
    const filtered = masterProducts.filter(c => c.category.toLowerCase() === cat.toLowerCase());
    showResults(filtered);
  } else {
    // Fallback: filter the static HTML cards by data-category
    const allCards = [...document.querySelectorAll("#allProducts .card, .products:not(#searchResults) .card")];
    const matching = allCards.filter(card =>
      (card.dataset.category || "").toLowerCase() === cat.toLowerCase()
    );
    showStaticResults(matching);
  }
}


// SHOW RESULTS (for DB products)
function showResults(list) {
  hideHeroSection();
  const dynamicContainer = document.getElementById("dynamicProductsContainer");
  if (dynamicContainer) dynamicContainer.style.display = "none";
  document.querySelectorAll(".products").forEach(p => {
    if (p.id !== "searchResults") p.style.display = "none";
  });

  searchResultsContainer.innerHTML = "";
  searchResultsContainer.style.display = "grid";

  if (list.length === 0) {
    searchResultsContainer.innerHTML = "<p style='grid-column: 1 / -1; text-align: center;'>No products found</p>";
    return;
  }

  list.forEach(item => {
    const card = buildProductCard(item);
    searchResultsContainer.appendChild(card);
  });
}

// SHOW RESULTS (for static HTML cards — fallback when DB is empty)
function showStaticResults(cards) {
  hideHeroSection();
  const dynamicContainer = document.getElementById("dynamicProductsContainer");
  if (dynamicContainer) dynamicContainer.style.display = "none";
  document.querySelectorAll(".products").forEach(p => {
    if (p.id !== "searchResults") p.style.display = "none";
  });

  searchResultsContainer.innerHTML = "";
  searchResultsContainer.style.display = "grid";

  if (cards.length === 0) {
    searchResultsContainer.innerHTML = "<p style='grid-column: 1 / -1; text-align: center;'>No products found</p>";
    return;
  }

  cards.forEach(card => {
    // Clone the card so the original stays in its hidden parent
    const clone = card.cloneNode(true);
    // Re-attach onclick to the button so addToCart still works
    const btn = clone.querySelector("button");
    if (btn && !btn.disabled) {
      btn.onclick = function () { addToCart(btn); };
    }
    searchResultsContainer.appendChild(clone);
  });
}



// Hide hero / features / section headings when browsing by category
function hideHeroSection() {
  document.querySelector(".hero") && (document.querySelector(".hero").style.display = "none");
  document.querySelector(".features-strip") && (document.querySelector(".features-strip").style.display = "none");
  // Hide all h2 headings (Today's Deals, Best Sellers)
  document.querySelectorAll("h2").forEach(h => h.style.display = "none");
}

// Restore hero / features / section headings
function restoreHeroSection() {
  document.querySelector(".hero") && (document.querySelector(".hero").style.display = "");
  document.querySelector(".features-strip") && (document.querySelector(".features-strip").style.display = "");
  document.querySelectorAll("h2").forEach(h => h.style.display = "");
  // Remove active highlight from all category buttons
  document.querySelectorAll(".cat-item").forEach(el => el.classList.remove("active"));
}

// SHOW HOME
function showHome() {
  const dynamicContainer = document.getElementById("dynamicProductsContainer");
  if (dynamicContainer) dynamicContainer.style.display = "grid";
  searchResultsContainer.style.display = "none";
  restoreHeroSection();
}

// CART
function addToCart(button) {
  let card = button.parentElement;

  let name = card.querySelector("p:nth-child(2)").innerText;
  let rawPrice = card.querySelector("p:nth-child(3)").innerText;
  let price = rawPrice.replace(/[^\d.]/g, "").trim();  // strips ₹, /kg etc
  let image = card.querySelector("img").src;
  // Read product_id from data attribute so this item can be server-synced
  let product_id = card.dataset.productId ? parseInt(card.dataset.productId) : null;

  let cart = JSON.parse(localStorage.getItem("cart")) || [];

  // Match by product_id if available, otherwise fall back to name
  let existing = product_id
    ? cart.find(item => item.product_id == product_id)
    : cart.find(item => item.name === name);

  if (existing) {
    existing.qty += 1;
  } else {
    cart.push({
      product_id: product_id,
      name: name,
      price: price,
      image: image,
      qty: 1
    });
  }

  localStorage.setItem("cart", JSON.stringify(cart));
  alert(name + " added to cart!");
  if (typeof updateCartBadge === "function") updateCartBadge();
}

// USER DROPDOWN
const userIcon = document.getElementById("userIcon");
const userDropdown = document.getElementById("userDropdown");
const logoutBtn = document.getElementById("logoutBtn");
const userName = document.getElementById("userName");

userIcon.addEventListener("click", e => {
  e.preventDefault();
  const user = JSON.parse(localStorage.getItem("user"));
  if (!user) {
    window.location.href = "login.html";
  } else {
    userDropdown.style.display =
      userDropdown.style.display === "block" ? "none" : "block";
    userName.textContent = "Hello, " + user.name;
  }
});

logoutBtn.addEventListener("click", e => {
  e.preventDefault();
  localStorage.removeItem("user");
  window.location.href = "login.html";
});

document.addEventListener("click", e => {
  if (!userIcon.contains(e.target) && !userDropdown.contains(e.target)) {
    userDropdown.style.display = "none";
  }
});
