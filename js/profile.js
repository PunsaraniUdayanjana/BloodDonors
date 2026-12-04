
document.addEventListener("DOMContentLoaded", () => {

    // =========================================
    // INITIALIZE PROFILE PAGE FEATURES
    // =========================================

    loadUserProfile();

    setupEditProfileModal();

    setupChangePasswordModal();

    setupDeleteAccountModal();

});


// =========================================
// 1. LOAD USER PROFILE
// =========================================

async function loadUserProfile() {

    try {

        // Fetch user profile data from the backend
        const response = await fetch("../php/profile/get_profile.php");

        const data = await response.json();

        if (!data.success) {

            alert(data.message || "Unable to load profile.");

            window.location.href = "login.html";

            return;
        }

        const user = data.user;

        // Display User Name
        document.getElementById("profileName").textContent =
            user.username || "User";

        document.getElementById("fullName").textContent =
            user.username || "Not available";


        // Display Email Address
        document.getElementById("profileEmail").textContent =
            user.email || "";

        document.getElementById("emailAddress").textContent =
            user.email || "Not available";


        // Display Account Created Date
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


        // Display Profile Image
        const profileImage = document.getElementById("profileImage");

        const defaultImage = "../images/home_image.png";

        profileImage.onerror = function () {

            this.onerror = null;

            this.src = defaultImage;

        };

        profileImage.src = user.profile_image || defaultImage;


        // Display Donor Registration Status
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
// 2. EDIT PROFILE MODAL
// =========================================

function setupEditProfileModal() {

    // Get Edit Profile Modal Elements
    const modal = document.getElementById("editProfileModal");

    const editButton = document.getElementById("editProfileBtn");

    const closeButton = document.getElementById("closeEditProfile");

    const cancelButton = document.getElementById("cancelEditProfile");

    const editForm = document.getElementById("editProfileForm");

    const nameInput = document.getElementById("editFullName");

    const emailInput = document.getElementById("editEmail");

    const photoInput = document.getElementById("editProfilePhoto");

    const previewImage = document.getElementById("editProfilePreview");


    // Check Required HTML Elements
    if (!modal || !editButton || !editForm) {

        console.error("Edit Profile Modal elements not found!");

        return;

    }


    // OPEN EDIT PROFILE MODAL
    editButton.addEventListener("click", () => {

        const user = window.currentProfileUser;

        if (!user) return;

        // Load Current User Details into the Form
        nameInput.value = user.username || "";

        emailInput.value = user.email || "";

        previewImage.src =
            user.profile_image || "../images/home_image.png";

        photoInput.value = "";

        modal.classList.add("active");

    });


    // CLOSE EDIT PROFILE MODAL
    function closeModal() {

        modal.classList.remove("active");

        editForm.reset();

        previewImage.src = "../images/home_image.png";

    }


    // Close Button
    if (closeButton) {

        closeButton.addEventListener("click", closeModal);

    }

    // Cancel Button
    if (cancelButton) {

        cancelButton.addEventListener("click", closeModal);

    }


    // CLOSE MODAL WHEN CLICKING OUTSIDE
    modal.addEventListener("click", (event) => {

        if (event.target === modal) {

            closeModal();

        }

    });


    // =========================================
    // PROFILE IMAGE PREVIEW AND VALIDATION
    // =========================================

    if (photoInput) {

        photoInput.addEventListener("change", () => {

            const file = photoInput.files[0];

            if (!file) return;


            // Validate Image File Type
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


            // Validate Image File Size
            if (file.size > 5 * 1024 * 1024) {

                alert("Image size must be less than 5MB.");

                photoInput.value = "";

                return;

            }


            // Display Selected Image Preview
            const reader = new FileReader();

            reader.onload = (event) => {

                previewImage.src = event.target.result;

            };

            reader.readAsDataURL(file);

        });

    }


    // =========================================
    // UPDATE USER PROFILE
    // =========================================

    editForm.addEventListener("submit", async (event) => {

        event.preventDefault();

        const username = nameInput.value.trim();


        // Validate Full Name
        if (username === "") {

            alert("Please enter your full name.");

            nameInput.focus();

            return;

        }


        // Get Submit Button and Original Text
        const submitButton = editForm.querySelector(
            'button[type="submit"]'
        );

        const originalButtonText = submitButton
            ? submitButton.innerHTML
            : "";


        try {

            // Disable Button While Updating
            if (submitButton) {

                submitButton.disabled = true;

                submitButton.textContent = "Saving...";

            }


            // Prepare Profile Form Data
            const formData = new FormData(editForm);

            formData.set("username", username);


            // Send Profile Update Request to Backend
            const response = await fetch(
                "../php/profile/update_profile.php",
                {
                    method: "POST",
                    body: formData
                }
            );


            const data = await response.json();


            // Check Profile Update Response
            if (!data.success) {

                alert(data.message || "Profile update failed.");

                return;

            }


            // Close Modal and Refresh Profile Details
            closeModal();

            await loadUserProfile();

            alert(data.message || "Profile updated successfully!");

        }

        catch (error) {

            console.error("Profile update error:", error);

            alert("Something went wrong while updating your profile.");

        }

        finally {

            // Restore Submit Button
            if (submitButton) {

                submitButton.disabled = false;

                submitButton.innerHTML = originalButtonText;

            }

        }

    });

}


// =========================================
// 3. CHANGE PASSWORD MODAL
// =========================================

function setupChangePasswordModal() {

    // Get Change Password Modal Elements
    const modal = document.getElementById("changePasswordModal");

    const openButton = document.getElementById("changePasswordBtn");

    const closeButton = document.getElementById("closeChangePassword");

    const cancelButton = document.getElementById("cancelChangePassword");

    const passwordForm = document.getElementById("changePasswordForm");

    const currentPassword = document.getElementById("currentPassword");

    const newPassword = document.getElementById("newPassword");

    const confirmPassword = document.getElementById("confirmPassword");


    // Check Required HTML Elements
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


    // OPEN CHANGE PASSWORD MODAL
    openButton.addEventListener("click", () => {

        passwordForm.reset();

        modal.classList.add("active");

        currentPassword.focus();

    });


    // CLOSE CHANGE PASSWORD MODAL
    function closePasswordModal() {

        modal.classList.remove("active");

        passwordForm.reset();

    }


    // Close and Cancel Buttons
    closeButton.addEventListener("click", closePasswordModal);

    cancelButton.addEventListener("click", closePasswordModal);


    // CLOSE MODAL WHEN CLICKING OUTSIDE
    modal.addEventListener("click", (event) => {

        if (event.target === modal) {

            closePasswordModal();

        }

    });


    // =========================================
    // CHANGE PASSWORD FORM SUBMISSION
    // =========================================

    passwordForm.addEventListener("submit", async (event) => {

        event.preventDefault();

        const current = currentPassword.value;

        const newPass = newPassword.value;

        const confirmPass = confirmPassword.value;


        // Validate Required Password Fields
        if (!current || !newPass || !confirmPass) {

            alert("Please fill in all password fields.");

            return;

        }


        // Validate New Password Length
        if (newPass.length < 8) {

            alert("New password must contain at least 8 characters.");

            newPassword.focus();

            return;

        }


        // Validate New Password Confirmation
        if (newPass !== confirmPass) {

            alert("New password and confirm password do not match.");

            confirmPassword.focus();

            return;

        }


        // Ensure New Password is Different
        if (current === newPass) {

            alert("New password must be different from your current password.");

            newPassword.focus();

            return;

        }


        // Get Submit Button and Original Text
        const submitButton = passwordForm.querySelector(
            'button[type="submit"]'
        );

        const originalButtonText = submitButton
            ? submitButton.innerHTML
            : "";


        try {

            // Disable Button While Updating
            if (submitButton) {

                submitButton.disabled = true;

                submitButton.textContent = "Updating...";

            }


            // Prepare Password Form Data
            const formData = new FormData(passwordForm);


            // Send Password Change Request to Backend
            const response = await fetch(
                "../php/profile/change_password.php",
                {
                    method: "POST",
                    body: formData
                }
            );


            const data = await response.json();


            // Check Password Change Response
            if (!data.success) {

                alert(data.message || "Password change failed.");

                return;

            }


            // Display Success Message and Close Modal
            alert(data.message || "Password changed successfully!");

            closePasswordModal();

        }

        catch (error) {

            console.error("Change password error:", error);

            alert("Something went wrong. Please try again.");

        }

        finally {

            // Restore Submit Button
            if (submitButton) {

                submitButton.disabled = false;

                submitButton.innerHTML = originalButtonText;

            }

        }

    });

}


// =========================================
// 4. DELETE ACCOUNT MODAL
// =========================================

function setupDeleteAccountModal() {

    // Get Delete Account Modal Elements
    const modal = document.getElementById("deleteAccountModal");

    const openButton = document.getElementById("deleteAccountBtn");

    const closeButton = document.getElementById("closeDeleteAccount");

    const cancelButton = document.getElementById("cancelDeleteAccount");

    const deleteForm = document.getElementById("deleteAccountForm");

    const passwordInput = document.getElementById("deleteAccountPassword");


    // CHECK REQUIRED HTML ELEMENTS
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


    // OPEN DELETE ACCOUNT MODAL
    openButton.addEventListener("click", () => {

        deleteForm.reset();

        modal.classList.add("active");

        passwordInput.focus();

    });


    // CLOSE DELETE ACCOUNT MODAL
    function closeDeleteModal() {

        modal.classList.remove("active");

        deleteForm.reset();

    }


    // Close and Cancel Buttons
    closeButton.addEventListener("click", closeDeleteModal);

    cancelButton.addEventListener("click", closeDeleteModal);


    // CLOSE MODAL WHEN CLICKING OUTSIDE
    modal.addEventListener("click", (event) => {

        if (event.target === modal) {

            closeDeleteModal();

        }

    });


    // =========================================
    // DELETE ACCOUNT FORM SUBMISSION
    // =========================================

    deleteForm.addEventListener("submit", (event) => {

        event.preventDefault();

        const password = passwordInput.value;


        // Validate Current Password
        if (!password) {

            alert("Please enter your current password.");

            passwordInput.focus();

            return;

        }


        // Backend Connection Will Be Added Next
        alert(
            "Password validation completed. Account deletion backend will be connected next."
        );

    });

}
