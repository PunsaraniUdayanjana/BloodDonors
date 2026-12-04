
document.addEventListener("DOMContentLoaded", () => {

    // =========================================
    // 1. LOGIN AND REGISTER FUNCTIONALITY
    // =========================================

    const container = document.querySelector(".container");
    const registerBtn = document.querySelector(".register-btn");
    const loginBtn = document.querySelector(".login-btn");

    // Switch to Register panel
    if (container && registerBtn) {
        registerBtn.addEventListener("click", () => {
            container.classList.add("active");
        });
    }

    // Switch to Login panel
    if (container && loginBtn) {
        loginBtn.addEventListener("click", () => {
            container.classList.remove("active");
        });
    }


    // =========================================
    // 2. GET URL PARAMETERS
    // =========================================

    const params = new URLSearchParams(window.location.search);

    const error = params.get("error");
    const form = params.get("form");

    const username = params.get("username");
    const email = params.get("email");


    // =========================================
    // 3. REGISTRATION ERROR HANDLING
    // =========================================

    if (error && form === "register") {

        // Display Register panel
        container.classList.add("active");

        // Display registration error message
        const errorBox = document.getElementById("registerError");

        if (errorBox) {
            errorBox.textContent = error;
            errorBox.style.display = "block";
        }


        // Restore Username
        const usernameInput = document.querySelector(
            '.form-box.register input[name="username"]'
        );

        if (usernameInput && username !== null) {
            usernameInput.value = username;
        }


        // Restore Email
        const emailInput = document.querySelector(
            '.form-box.register input[name="email"]'
        );

        if (emailInput && email !== null) {
            emailInput.value = email;
        }


        // Restore normal animations
        setTimeout(() => {
            document.documentElement.classList.remove("register-error");
        }, 100);
    }


    // =========================================
    // 4. LOGIN ERROR HANDLING
    // =========================================

    if (error && form === "login") {

        // Display Login panel
        container.classList.remove("active");

        // Display login error message
        const errorBox = document.getElementById("loginError");

        if (errorBox) {
            errorBox.textContent = error;
            errorBox.style.display = "block";
        }


        // Restore Username
        const usernameInput = document.querySelector(
            '.form-box.login input[name="username"]'
        );

        if (usernameInput && username !== null) {
            usernameInput.value = username;
        }
    }

});
