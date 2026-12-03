
document.addEventListener("DOMContentLoaded", () => {

    loadUserProfile();

    setupEditProfileModal();

    setupChangePasswordModal();

    setupDeleteAccountModal();

});


// =========================================
// LOAD USER PROFILE
// =========================================

async function loadUserProfile() {

    try {

        const response = await fetch("../php/profile/get_profile.php");

        const data = await response.json();

        if (!data.success) {

            alert(data.message || "Unable to load profile.");

            window.location.href = "login.html";

            return;
        }

        const user = data.user;

        // User Name
        document.getElementById("profileName").textContent =
            user.username || "User";

        document.getElementById("fullName").textContent =
            user.username || "Not available";


        // Email
        document.getElementById("profileEmail").textContent =
            user.email || "";

        document.getElementById("emailAddress").textContent =
            user.email || "Not available";


        // Account Created Date
        if (user.created_at) {

            const date = new Date(
                user.created_at.replace(" ", "T")
            );

            document.getElementById("accountCreated").textContent =
                date.toLocaleDateString("en-GB", {
                    day: "2-digit",
                    month: "long",
                    year: "numeric"
                });

        } else {

            document.getElementById("accountCreated").textContent =
                "Not available";

        }


        // Profile Image
        const profileImage = document.getElementById("profileImage");

        const defaultImage = "../images/home_image.png";

        profileImage.onerror = function () {

            this.onerror = null;

            this.src = defaultImage;

        };

        profileImage.src = user.profile_image || defaultImage;


        // Donor Status
        const donorStatus = document.getElementById("donorStatus");

        donorStatus.style.display = user.is_donor
            ? "inline-flex"
            : "none";


        // Store Current User Data
        window.currentProfileUser = user;

        console.log("User profile loaded successfully!");

    }

    catch (error) {

        console.error("Profile loading error:", error);

        alert("Something went wrong while loading your profile.");

    }

}


// =========================================
// EDIT PROFILE MODAL
// =========================================

function setupEditProfileModal() {

    const modal = document.getElementById("editProfileModal");

    const editButton = document.getElementById("editProfileBtn");

    const closeButton = document.getElementById("closeEditProfile");

    const cancelButton = document.getElementById("cancelEditProfile");

    const editForm = document.getElementById("editProfileForm");

    const nameInput = document.getElementById("editFullName");

    const emailInput = document.getElementById("editEmail");

    const photoInput = document.getElementById("editProfilePhoto");

    const previewImage = document.getElementById("editProfilePreview");


    if (!modal || !editButton || !editForm) {

        console.error("Edit Profile Modal elements not found!");

        return;

    }


    // OPEN MODAL
    editButton.addEventListener("click", () => {

        const user = window.currentProfileUser;

        if (!user) return;

        nameInput.value = user.username || "";

        emailInput.value = user.email || "";

        previewImage.src =
            user.profile_image || "../images/home_image.png";

        photoInput.value = "";

        modal.classList.add("active");

    });


    // CLOSE MODAL
    function closeModal() {

        modal.classList.remove("active");

        editForm.reset();

        previewImage.src = "../images/home_image.png";

    }


    if (closeButton) {

        closeButton.addEventListener("click", closeModal);

    }

    if (cancelButton) {

        cancelButton.addEventListener("click", closeModal);

    }


    // CLOSE WHEN CLICKING OUTSIDE
    modal.addEventListener("click", (event) => {

        if (event.target === modal) {

            closeModal();

        }

    });


    // IMAGE PREVIEW
    if (photoInput) {

        photoInput.addEventListener("change", () => {

            const file = photoInput.files[0];

            if (!file) return;


            const allowedTypes = [
                "image/jpeg",
                "image/png",
                "image/webp"
            ];


            if (!allowedTypes.includes(file.type)) {

                alert("Please select a JPG, PNG or WEBP image.");

                photoInput.value = "";

                return;

            }


            if (file.size > 5 * 1024 * 1024) {

                alert("Image size must be less than 5MB.");

                photoInput.value = "";

                return;

            }


            const reader = new FileReader();

            reader.onload = (event) => {

                previewImage.src = event.target.result;

            };

            reader.readAsDataURL(file);

        });

    }


    // UPDATE PROFILE
    editForm.addEventListener("submit", async (event) => {

        event.preventDefault();

        const username = nameInput.value.trim();


        if (username === "") {

            alert("Please enter your full name.");

            nameInput.focus();

            return;

        }


        const submitButton = editForm.querySelector(
            'button[type="submit"]'
        );

        const originalButtonText = submitButton
            ? submitButton.innerHTML
            : "";


        try {

            if (submitButton) {

                submitButton.disabled = true;

                submitButton.textContent = "Saving...";

            }


            const formData = new FormData(editForm);

            formData.set("username", username);


            const response = await fetch(
                "../php/profile/update_profile.php",
                {
                    method: "POST",
                    body: formData
                }
            );


            const data = await response.json();


            if (!data.success) {

                alert(data.message || "Profile update failed.");

                return;

            }


            closeModal();

            await loadUserProfile();

            alert(data.message || "Profile updated successfully!");

        }

        catch (error) {

            console.error("Profile update error:", error);

            alert("Something went wrong while updating your profile.");

        }

        finally {

            if (submitButton) {

                submitButton.disabled = false;

                submitButton.innerHTML = originalButtonText;

            }

        }

    });

}


// =========================================
// CHANGE PASSWORD MODAL
// =========================================

function setupChangePasswordModal() {

    const modal = document.getElementById("changePasswordModal");

    const openButton = document.getElementById("changePasswordBtn");

    const closeButton = document.getElementById("closeChangePassword");

    const cancelButton = document.getElementById("cancelChangePassword");

    const passwordForm = document.getElementById("changePasswordForm");

    const currentPassword = document.getElementById("currentPassword");

    const newPassword = document.getElementById("newPassword");

    const confirmPassword = document.getElementById("confirmPassword");


    if (
        !modal ||
        !openButton ||
        !closeButton ||
        !cancelButton ||
        !passwordForm ||
        !currentPassword ||
        !newPassword ||
        !confirmPassword
    ) {

        console.error("Change Password Modal elements not found!");

        return;

    }


    // OPEN MODAL
    openButton.addEventListener("click", () => {

        passwordForm.reset();

        modal.classList.add("active");

        currentPassword.focus();

    });


    // CLOSE MODAL
    function closePasswordModal() {

        modal.classList.remove("active");

        passwordForm.reset();

    }


    closeButton.addEventListener("click", closePasswordModal);

    cancelButton.addEventListener("click", closePasswordModal);


    // CLOSE WHEN CLICKING OUTSIDE
    modal.addEventListener("click", (event) => {

        if (event.target === modal) {

            closePasswordModal();

        }

    });


    // CHANGE PASSWORD BACKEND
    passwordForm.addEventListener("submit", async (event) => {

        event.preventDefault();

        const current = currentPassword.value;

        const newPass = newPassword.value;

        const confirmPass = confirmPassword.value;


        if (!current || !newPass || !confirmPass) {

            alert("Please fill in all password fields.");

            return;

        }


        if (newPass.length < 8) {

            alert("New password must contain at least 8 characters.");

            newPassword.focus();

            return;

        }


        if (newPass !== confirmPass) {

            alert("New password and confirm password do not match.");

            confirmPassword.focus();

            return;

        }


        if (current === newPass) {

            alert("New password must be different from your current password.");

            newPassword.focus();

            return;

        }


        const submitButton = passwordForm.querySelector(
            'button[type="submit"]'
        );

        const originalButtonText = submitButton
            ? submitButton.innerHTML
            : "";


        try {

            if (submitButton) {

                submitButton.disabled = true;

                submitButton.textContent = "Updating...";

            }


            const formData = new FormData(passwordForm);


            const response = await fetch(
                "../php/profile/change_password.php",
                {
                    method: "POST",
                    body: formData
                }
            );


            const data = await response.json();


            if (!data.success) {

                alert(data.message || "Password change failed.");

                return;

            }


            alert(data.message || "Password changed successfully!");

            closePasswordModal();

        }

        catch (error) {

            console.error("Change password error:", error);

            alert("Something went wrong. Please try again.");

        }

        finally {

            if (submitButton) {

                submitButton.disabled = false;

                submitButton.innerHTML = originalButtonText;

            }

        }

    });

}


// =========================================
// DELETE ACCOUNT MODAL
// =========================================

function setupDeleteAccountModal() {

    const modal = document.getElementById("deleteAccountModal");

    const openButton = document.getElementById("deleteAccountBtn");

    const closeButton = document.getElementById("closeDeleteAccount");

    const cancelButton = document.getElementById("cancelDeleteAccount");

    const deleteForm = document.getElementById("deleteAccountForm");

    const passwordInput = document.getElementById("deleteAccountPassword");


    // CHECK HTML ELEMENTS
    if (
        !modal ||
        !openButton ||
        !closeButton ||
        !cancelButton ||
        !deleteForm ||
        !passwordInput
    ) {

        console.error("Delete Account Modal elements not found!");

        return;

    }


    console.log("Delete Account Modal initialized successfully!");


    // OPEN MODAL
    openButton.addEventListener("click", () => {

        deleteForm.reset();

        modal.classList.add("active");

        passwordInput.focus();

    });


    // CLOSE MODAL
    function closeDeleteModal() {

        modal.classList.remove("active");

        deleteForm.reset();

    }


    closeButton.addEventListener("click", closeDeleteModal);

    cancelButton.addEventListener("click", closeDeleteModal);


    // CLOSE WHEN CLICKING OUTSIDE
    modal.addEventListener("click", (event) => {

        if (event.target === modal) {

            closeDeleteModal();

        }

    });


    // DELETE ACCOUNT FORM
    deleteForm.addEventListener("submit", (event) => {

        event.preventDefault();

        const password = passwordInput.value;


        if (!password) {

            alert("Please enter your current password.");

            passwordInput.focus();

            return;

        }


        // Backend connection will be added next.
        alert(
            "Password validation completed. Account deletion backend will be connected next."
        );

    });

}
