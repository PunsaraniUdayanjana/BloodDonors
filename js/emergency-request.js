
document.addEventListener("DOMContentLoaded", async function () {

    const popupContainer = document.getElementById(
        "emergency-popup-container"
    );

    if (!popupContainer) {
        console.error("Emergency popup container not found!");
        return;
    }

    // =========================================
    // 1. LOAD EMERGENCY POPUP HTML
    // =========================================

    try {

        const response = await fetch(
            "../components/emergency-request.html"
        );

        if (!response.ok) {
            throw new Error("Failed to load popup HTML");
        }

        const html = await response.text();

        popupContainer.innerHTML = html;

        console.log("Emergency popup loaded successfully!");

    } catch (error) {

        console.error("Popup loading error:", error);
        return;

    }

    // =========================================
    // 2. GET POPUP ELEMENTS
    // =========================================

    const overlay = document.getElementById("emergencyOverlay");
    const closeButton = document.getElementById("closeEmergency");
    const emergencyForm = document.getElementById("emergencyForm");

    if (!overlay || !closeButton || !emergencyForm) {
        console.error("Emergency popup elements not found!");
        return;
    }

    // =========================================
    // 3. OPEN POPUP
    // =========================================

    document.addEventListener("click", function (event) {

        const openButton = event.target.closest(
            "[data-open-emergency]"
        );

        if (openButton) {

            event.preventDefault();

            overlay.classList.add("active");
            document.body.classList.add("modal-open");

            console.log("Emergency popup opened!");

        }

    });

    // =========================================
    // 4. CLOSE POPUP
    // =========================================

    function closePopup() {

        overlay.classList.remove("active");
        document.body.classList.remove("modal-open");

    }

    closeButton.addEventListener("click", closePopup);

    // Click outside popup
    overlay.addEventListener("click", function (event) {

        if (event.target === overlay) {
            closePopup();
        }

    });

    // Escape key
    document.addEventListener("keydown", function (event) {

        if (
            event.key === "Escape" &&
            overlay.classList.contains("active")
        ) {
            closePopup();
        }

    });

    // =========================================
    // 5. EMERGENCY FORM SUBMISSION
    // =========================================

    emergencyForm.addEventListener("submit", async function (event) {

        event.preventDefault();

        // Validate age
        const age = Number(
            document.getElementById("requesterAge").value
        );

        if (!Number.isInteger(age) || age < 1 || age > 120) {

            alert("Please enter a valid age.");
            return;

        }

        const submitButton = emergencyForm.querySelector(
            ".submit-request"
        );

        if (!submitButton) {
            console.error("Submit button not found!");
            return;
        }

        // Prevent duplicate submissions
        submitButton.disabled = true;
        submitButton.textContent = "Submitting...";

        try {

            // Collect form data
            const formData = new FormData(emergencyForm);

            // Send request to PHP backend
            const response = await fetch(
                "../php/emergency/submit_request.php",
                {
                    method: "POST",
                    body: formData
                }
            );

            const result = await response.json();

            if (!response.ok) {
                throw new Error(
                    result.message || "Request submission failed."
                );
            }

            if (result.success) {

                alert(result.message);

                console.log(
                    "Emergency Request ID:",
                    result.request_id
                );

                emergencyForm.reset();
                closePopup();

            } else {

                alert(
                    result.message || "Failed to submit emergency request."
                );

            }

        } catch (error) {

            console.error(
                "Emergency request submission error:",
                error
            );

            alert(
                error.message ||
                "Something went wrong. Please try again."
            );

        } finally {

            submitButton.disabled = false;
            submitButton.textContent = "Submit Emergency Request";

        }

    });

});
