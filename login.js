document.addEventListener("DOMContentLoaded", function () {
  const form = document.getElementById("loginForm");
  const errorMsg = document.getElementById("errorMsg");

  // If already logged in → redirect to home
  if (localStorage.getItem("user")) {
    window.location.href = "index.html";
    return;
  }

  form.addEventListener("submit", function (e) {
    e.preventDefault();

    const email = document.getElementById("email").value.trim();
    const password = document.getElementById("password").value.trim();

    fetch("login.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ email, password })
    })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          localStorage.setItem("user", JSON.stringify(data.user));
          window.location.href = "index.html";
        } else {
          errorMsg.textContent = data.message;
        }
      })
      .catch(err => {
        console.error(err);
        errorMsg.textContent = "Server error. Try again later.";
      });
  });
});