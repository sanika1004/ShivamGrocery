// Redirect to home if already logged in
if (localStorage.getItem("user")) {
    window.location.href = "index.html";
}

document.getElementById("signupForm").addEventListener("submit", function (e) {
    e.preventDefault();

    let name = document.getElementById("name").value.trim();
    let email = document.getElementById("email").value.trim();
    let phone = document.getElementById("phone").value.trim();
    let pincode = document.getElementById("pincode").value.trim();
    let city = document.getElementById("city").value.trim();
    let address = document.getElementById("address").value.trim();
    let password = document.getElementById("password").value; // ⚠️ do NOT trim passwords
    let errorMsg = document.getElementById("errorMsg");

    // Phone validation
    if (!/^[0-9]{10}$/.test(phone)) {
        errorMsg.innerText = "Phone number must be exactly 10 digits.";
        return;
    }

    // Pincode validation
    let pin = parseInt(pincode);
    if (pin < 421201 || pin > 421205) {
        errorMsg.innerText = "Delivery available only between pincode 421201 - 421205.";
        return;
    }


    // Address validation
    if (address.length < 10) {
        errorMsg.innerText = "Please enter your full street / flat / area details (at least 10 characters).";
        return;
    }

    // Password validation
    if (password.length < 8) {
        errorMsg.innerText = "Password must be at least 8 characters.";
        return;
    }

    // Combine address with city
    let fullAddress = address + ", " + city;

    // Send to backend
    fetch("register.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ name, email, phone, pincode, address: fullAddress, password })
    })
        .then(res => res.json())
        .then(data => {
            if (data.status === "success") {
                // Pass email via URL so OTP page doesn't need PHP session
                window.location.href = "verify_otp.html?email=" + encodeURIComponent(data.email);
            } else {
                errorMsg.innerText = data.message;
            }
        })
        .catch(err => {
            console.error(err);
            errorMsg.innerText = "Server error. Try again later.";
        });
});
