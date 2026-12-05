// Read email from URL: verify_otp.html?email=user@example.com
const urlParams = new URLSearchParams(window.location.search);
const email = urlParams.get("email");

if (!email) {
    document.getElementById("errorMsg").innerText = "Session expired. Please sign up again.";
    document.getElementById("verifyBtn").disabled = true;
} else {
    // Show masked email so user knows where OTP was sent
    const display = document.querySelector("p");
    if (display) display.innerText = "We've sent a 6-digit OTP to " + email;
}

document.getElementById("verifyBtn").addEventListener("click", function () {
    let otp = document.getElementById("otp").value.trim();
    let errorMsg = document.getElementById("errorMsg");

    if (!/^\d{6}$/.test(otp)) {
        errorMsg.innerText = "Please enter a valid 6-digit OTP.";
        return;
    }

    fetch("verify_otp.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ otp: otp, email: email })
    })
        .then(res => res.json())
        .then(data => {
            if (data.status === "success") {
                alert("OTP verified! You can now login.");
                window.location.href = "login.html";
            } else {
                errorMsg.innerText = data.message;
            }
        })
        .catch(() => {
            errorMsg.innerText = "Network error. Please try again.";
        });
});

// Resend OTP button
const resendBtn = document.getElementById("resendBtn");
if (resendBtn) {
    resendBtn.addEventListener("click", function () {
        if (!email) {
            alert("Cannot resend — email not found. Please sign up again.");
            window.location.href = "signup.html";
            return;
        }

        resendBtn.textContent = "Sending...";
        resendBtn.style.pointerEvents = "none";

        fetch("resend_otp.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ email: email })
        })
            .then(res => res.json())
            .then(data => {
                document.getElementById("errorMsg").style.color = data.status === "success" ? "green" : "red";
                document.getElementById("errorMsg").innerText = data.message;
                resendBtn.textContent = "Resend OTP";
                resendBtn.style.pointerEvents = "auto";
            })
            .catch(() => {
                document.getElementById("errorMsg").innerText = "Network error. Please try again.";
                resendBtn.textContent = "Resend OTP";
                resendBtn.style.pointerEvents = "auto";
            });
    });
}