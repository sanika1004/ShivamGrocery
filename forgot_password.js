document.getElementById("forgotForm").addEventListener("submit", function (e) {
    e.preventDefault();

    const email = document.getElementById("email").value.trim();
    const statusMsg = document.getElementById("statusMsg");
    const sendBtn = document.getElementById("sendBtn");

    if (!email) {
        statusMsg.style.color = "red";
        statusMsg.textContent = "Please enter your email.";
        return;
    }

    sendBtn.disabled = true;
    sendBtn.textContent = "Sending...";
    statusMsg.style.color = "#5C3A21";
    statusMsg.textContent = "";

    fetch("forgot_password.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ email })
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                statusMsg.style.color = "green";
                statusMsg.textContent = "OTP sent! Check your email.";
                // Store email temporarily to use on reset page
                sessionStorage.setItem("reset_email", email);
                setTimeout(() => {
                    window.location.href = "reset_password.html";
                }, 1800);
            } else {
                statusMsg.style.color = "red";
                statusMsg.textContent = data.message || "Something went wrong.";
                sendBtn.disabled = false;
                sendBtn.textContent = "Send OTP";
            }
        })
        .catch(() => {
            statusMsg.style.color = "red";
            statusMsg.textContent = "Server error. Please try again.";
            sendBtn.disabled = false;
            sendBtn.textContent = "Send OTP";
        });
});
