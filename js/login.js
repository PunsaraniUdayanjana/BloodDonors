
document.addEventListener("DOMContentLoaded", () => {

    // Login and Register functionality
    const container = document.querySelector(".container");
    const registerBtn = document.querySelector(".register-btn");
    const loginBtn = document.querySelector(".login-btn");

    if (container && registerBtn) {
        registerBtn.addEventListener("click", () => {
            container.classList.add("active");
        });
    }

    if (container && loginBtn) {
        loginBtn.addEventListener("click", () => {
            container.classList.remove("active");
        });
    }


    // URL Parameters
    const params = new URLSearchParams(window.location.search);

    const error = params.get("error");
    const form = params.get("form");

    const username = params.get("username");
    const email = params.get("email");


    // Registration Error Handling
    if (error && form === "register") {

        container.classList.add("active");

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


    // Login Error Handling
    if (error && form === "login") {

        // Display Login Panel
        container.classList.remove("active");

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
