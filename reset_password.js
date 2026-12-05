document.addEventListener("DOMContentLoaded", function () {
    // If we have no email in session (user landed directly), send back
    if (!sessionStorage.getItem("reset_email")) {
        window.location.href = "forgot_password.html";
        return;
    }
});

document.getElementById("resetForm").addEventListener("submit", function (e) {
    e.preventDefault();

    const otp = document.getElementById("otp").value.trim();
    const newPassword = document.getElementById("newPassword").value.trim();
    const confirmPassword = document.getElementById("confirmPassword").value.trim();
    const statusMsg = document.getElementById("statusMsg");
    const resetBtn = document.getElementById("resetBtn");
    const email = sessionStorage.getItem("reset_email");

    statusMsg.textContent = "";

    if (!otp || otp.length !== 6) {
        statusMsg.style.color = "red";
        statusMsg.textContent = "Enter a valid 6-digit OTP.";
        return;
    }

    if (newPassword.length < 8) {
        statusMsg.style.color = "red";
        statusMsg.textContent = "Password must be at least 8 characters.";
        return;
    }

    if (newPassword !== confirmPassword) {
        statusMsg.style.color = "red";
        statusMsg.textContent = "Passwords do not match.";
        return;
    }

    resetBtn.disabled = true;
    resetBtn.textContent = "Resetting...";

    fetch("reset_password.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ email, otp, new_password: newPassword })
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                statusMsg.style.color = "green";
                statusMsg.textContent = "Password reset successful! Redirecting to login...";
                sessionStorage.removeItem("reset_email");
                setTimeout(() => {
                    window.location.href = "login.html";
                }, 2000);
            } else {
                statusMsg.style.color = "red";
                statusMsg.textContent = data.message || "Reset failed. Try again.";
                resetBtn.disabled = false;
                resetBtn.textContent = "Reset Password";
            }
        })
        .catch(() => {
            statusMsg.style.color = "red";
            statusMsg.textContent = "Server error. Please try again.";
            resetBtn.disabled = false;
            resetBtn.textContent = "Reset Password";
        });
});
