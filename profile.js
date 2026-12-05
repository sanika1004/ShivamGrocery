document.addEventListener("DOMContentLoaded", function () {
    // Redirect to login if not logged in
    let user = JSON.parse(localStorage.getItem("user"));
    if (!user) {
        window.location.href = "login.html";
        return;
    }

    // Populate fields with user data from localStorage
    document.getElementById("name").value = user.name || "";
    document.getElementById("email").value = user.email || "";
    document.getElementById("phone").value = user.phone || "";
    document.getElementById("pincode").value = user.pincode || "";

    // Split city from address if stored as "Street, City"
    let storedAddress = user.address || "";
    let lastComma = storedAddress.lastIndexOf(", ");
    if (lastComma !== -1) {
        document.getElementById("address").value = storedAddress.substring(0, lastComma);
        document.getElementById("city").value = storedAddress.substring(lastComma + 2);
    } else {
        document.getElementById("address").value = storedAddress;
        document.getElementById("city").value = "";
    }
});

function saveProfile() {
    let user = JSON.parse(localStorage.getItem("user")) || {};
    const msg = document.getElementById("msg");

    const name = document.getElementById("name").value.trim();
    const email = document.getElementById("email").value.trim();
    const phone = document.getElementById("phone").value.trim();
    const pincode = document.getElementById("pincode").value.trim();
    const city = document.getElementById("city").value.trim();
    const address = document.getElementById("address").value.trim();

    // Basic validation
    if (!name || !email || !phone || !pincode || !city || !address) {
        msg.style.color = "red";
        msg.textContent = "All fields are required.";
        return;
    }

    if (!/^[0-9]{10}$/.test(phone)) {
        msg.style.color = "red";
        msg.textContent = "Phone must be 10 digits.";
        return;
    }


    // Combine street address with city
    let fullAddress = address + ", " + city;

    // Update localStorage
    user.name = name;
    user.email = email;
    user.phone = phone;
    user.pincode = pincode;
    user.address = fullAddress;
    localStorage.setItem("user", JSON.stringify(user));

    // Update in database
    if (user.user_id) {
        fetch("update_user.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                user_id: user.user_id,
                name: user.name,
                email: user.email,
                phone: user.phone,
                pincode: user.pincode,
                address: user.address
            })
        })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    msg.style.color = "green";
                    msg.textContent = "Profile updated successfully!";
                } else {
                    msg.style.color = "red";
                    msg.textContent = "Error: " + (data.message || "Could not update.");
                }
            })
            .catch(() => {
                msg.style.color = "red";
                msg.textContent = "Server error. Changes saved locally only.";
            });
    } else {
        msg.style.color = "green";
        msg.textContent = "Profile saved locally!";
    }
}

function logout() {
    localStorage.removeItem("user");
    window.location.href = "login.html";
}

