
document.addEventListener("DOMContentLoaded", async function () {

    // =========================================
    // 1. GET EMERGENCY POPUP CONTAINER
    // =========================================

    const popupContainer = document.getElementById(
        "emergency-popup-container"
    );

    if (!popupContainer) {
        console.error("Emergency popup container not found!");
        return;
    }


    // =========================================
    // 2. LOAD EMERGENCY POPUP HTML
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
    // 3. GET POPUP ELEMENTS
    // =========================================

    const overlay = document.getElementById("emergencyOverlay");
    const closeButton = document.getElementById("closeEmergency");
    const emergencyForm = document.getElementById("emergencyForm");

    if (!overlay || !closeButton || !emergencyForm) {
        console.error("Emergency popup elements not found!");
        return;
    }


    // =========================================
    // 4. OPEN EMERGENCY POPUP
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
    // 5. CLOSE EMERGENCY POPUP
    // =========================================

    function closePopup() {

        overlay.classList.remove("active");
        document.body.classList.remove("modal-open");

    }


    // Close popup using close button
    closeButton.addEventListener("click", closePopup);


    // Close popup when clicking outside the popup
    overlay.addEventListener("click", function (event) {

        if (event.target === overlay) {
            closePopup();
        }

    });


    // Close popup using Escape key
    document.addEventListener("keydown", function (event) {

        if (
            event.key === "Escape" &&
            overlay.classList.contains("active")
        ) {
            closePopup();
        }

    });


    // =========================================
    // 6. EMERGENCY FORM SUBMISSION
    // =========================================

    emergencyForm.addEventListener("submit", async function (event) {

        event.preventDefault();


        // =====================================
        // 6.1 VALIDATE REQUESTER AGE
        // =====================================

        const age = Number(
            document.getElementById("requesterAge").value
        );

        if (!Number.isInteger(age) || age < 1 || age > 120) {

            alert("Please enter a valid age.");
            return;

        }


        // =====================================
        // 6.2 GET SUBMIT BUTTON
        // =====================================

        const submitButton = emergencyForm.querySelector(
            ".submit-request"
        );

        if (!submitButton) {
            console.error("Submit button not found!");
            return;
        }


        // =====================================
        // 6.3 PREVENT DUPLICATE SUBMISSIONS
        // =====================================

        submitButton.disabled = true;
        submitButton.textContent = "Submitting...";


        // =====================================
        // 6.4 COLLECT AND SEND FORM DATA
        // =====================================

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


            // =====================================
            // 6.5 CHECK SERVER RESPONSE
            // =====================================

            if (!response.ok) {
                throw new Error(
                    result.message || "Request submission failed."
                );
            }


            // =====================================
            // 6.6 HANDLE SUCCESSFUL SUBMISSION
            // =====================================

            if (result.success) {

                alert(result.message);

                console.log(
                    "Emergency Request ID:",
                    result.request_id
                );

                // Reset form and close popup
                emergencyForm.reset();
                closePopup();

            } else {

                // Display submission error
                alert(
                    result.message || "Failed to submit emergency request."
                );

            }

        } catch (error) {

            // Handle submission errors
            console.error(
                "Emergency request submission error:",
                error
            );

            alert(
                error.message ||
                "Something went wrong. Please try again."
            );

        } finally {

            // Restore submit button after submission
            submitButton.disabled = false;
            submitButton.textContent = "Submit Emergency Request";

        }

    });

});
