
document.addEventListener("DOMContentLoaded", () => {

    // =========================================
    // 1. GET HTML ELEMENTS
    // =========================================

    const donorCardsContainer =
        document.getElementById("donorCardsContainer");

    const donorCount =
        document.getElementById("donorCount");

    const donorDetailsModal =
        document.getElementById("donorDetailsModal");

    // Check Required HTML Elements
    if (!donorCardsContainer || !donorCount || !donorDetailsModal) {
        console.error("Available Donors: Required HTML elements are missing.");
        return;
    }


    // =========================================
    // 2. STORE RESPONDED DONORS
    // =========================================

    let respondedDonors = [];


    // =========================================
    // 3. HTML ESCAPE FUNCTION
    // =========================================

    function escapeHTML(value) {

        return String(value ?? "").replace(/[&<>"']/g, character => {

            const entities = {
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#039;"
            };

            return entities[character];

        });

    }


    // =========================================
    // 4. FORMAT RESPONSE DATE & TIME
    // =========================================

    function formatResponseDateTime(dateTime) {

        if (!dateTime) {
            return "Not available";
        }

        const date = new Date(
            String(dateTime).replace(" ", "T")
        );

        if (isNaN(date.getTime())) {
            return "Not available";
        }

        return date.toLocaleString("en-GB", {
            day: "2-digit",
            month: "short",
            year: "numeric",
            hour: "2-digit",
            minute: "2-digit",
            hour12: true
        });

    }


    // =========================================
    // 5. DONOR IMAGE PATH
    // =========================================

    function getDonorImagePath(imagePath) {

        if (!imagePath) {
            return "../images/default-profile.png";
        }

        imagePath = String(imagePath).replace(/\\/g, "/");

        if (
            imagePath.startsWith("http://") ||
            imagePath.startsWith("https://") ||
            imagePath.startsWith("/")
        ) {
            return imagePath;
        }

        imagePath = imagePath.replace(/^(\.\.\/)+/, "");

        return "../" + imagePath;

    }


    // =========================================
    // 6. SHOW DONOR DETAILS POPUP
    // =========================================

    function showDonorDetails(donor) {

        const imagePath = getDonorImagePath(donor.profile_image);

        // Generate Donor Details Modal Content
        donorDetailsModal.innerHTML = `

            <div class="donor-details-content">

                <!-- Close Details Popup Button -->
                <button
                    type="button"
                    class="donor-details-close"
                    aria-label="Close">
                    &times;
                </button>

                <!-- Modal Heading -->
                <h2>Donor Details</h2>

                <!-- Registered Donor Badge -->
                <div class="registered-donor-badge">
                    <i class="fa-solid fa-circle-check"></i>
                    Registered Donor
                </div>

                <!-- Donor Profile Image -->
                <img
                    class="donor-detail-image"
                    src="${escapeHTML(imagePath)}"
                    alt="Donor profile image"
                    onerror="this.onerror=null;this.src='../images/default-profile.png';"
                >

                <!-- Donor Personal Details -->
                <div class="donor-detail-item">
                    <i class="fa-solid fa-user"></i>
                    <strong>Name:</strong>
                    ${escapeHTML(donor.full_name)}
                </div>

                <!-- Blood Group -->
                <div class="donor-detail-item">
                    <i class="fa-solid fa-droplet"></i>
                    <strong>Blood Group:</strong>
                    ${escapeHTML(donor.blood_group)}
                </div>

                <!-- Donor Age -->
                <div class="donor-detail-item">
                    <i class="fa-solid fa-calendar"></i>
                    <strong>Age:</strong>
                    ${escapeHTML(donor.age)}
                </div>

                <!-- Donor Weight -->
                <div class="donor-detail-item">
                    <i class="fa-solid fa-weight-scale"></i>
                    <strong>Weight:</strong>
                    ${escapeHTML(donor.weight)} kg
                </div>

                <!-- Donor Location -->
                <div class="donor-detail-item">
                    <i class="fa-solid fa-location-dot"></i>
                    <strong>Location:</strong>
                    ${escapeHTML(donor.town_district || "Not specified")}
                </div>

                <!-- Last Blood Donation Date -->
                <div class="donor-detail-item">
                    <i class="fa-solid fa-calendar-check"></i>
                    <strong>Last Donated Date:</strong>
                    ${escapeHTML(donor.last_donated_date || "Not specified")}
                </div>

                <!-- Chronic Illnesses and Medications -->
                <div class="donor-detail-item">
                    <i class="fa-solid fa-notes-medical"></i>
                    <strong>Illnesses:</strong>
                    ${escapeHTML(donor.illnesses || "Not specified")}
                </div>

            </div>

        `;

        // Display Donor Details Modal
        donorDetailsModal.classList.add("active");

    }


    // =========================================
    // 7. CLOSE DONOR DETAILS POPUP
    // =========================================

    // Close Popup When Clicking Outside or Close Button
    donorDetailsModal.addEventListener("click", event => {

        if (
            event.target === donorDetailsModal ||
            event.target.closest(".donor-details-close")
        ) {

            donorDetailsModal.classList.remove("active");

        }

    });


    // Close Popup Using Escape Key
    document.addEventListener("keydown", event => {

        if (event.key === "Escape") {
            donorDetailsModal.classList.remove("active");
        }

    });


    // =========================================
    // 8. LOAD RESPONDED DONORS
    // =========================================

    async function loadRespondedDonors() {

        try {

            // Display Loading State
            donorCardsContainer.innerHTML = `
                <div class="empty-state">

                    <div class="empty-icon">
                        <i class="fa-solid fa-spinner fa-spin"></i>
                    </div>

                    <h3>Loading Donors...</h3>

                    <p>
                        Please wait while we load donor responses.
                    </p>

                </div>
            `;

            // Fetch Responded Donor Records
            const response = await fetch(
                "../php/emergency/get_responses.php"
            );

            const result = await response.json();

            // Check API Response
            if (!response.ok || !result.success) {

                throw new Error(
                    result.message || "Failed to load donors."
                );

            }

            // Store Donor Records
            respondedDonors = Array.isArray(result.donors)
                ? result.donors
                : [];

            // Update Total Donor Count
            donorCount.textContent = `${respondedDonors.length} Donors`;


            // =========================================
            // 9. CHECK DONOR RECORDS
            // =========================================

            // Display Empty State When No Donors Are Available
            if (respondedDonors.length === 0) {

                donorCardsContainer.innerHTML = `
                    <div class="empty-state">

                        <div class="empty-icon">
                            <i class="fa-solid fa-droplet"></i>
                        </div>

                        <h3>No Responded Donors Yet</h3>

                        <p>
                            When donors respond to your emergency
                            requests, their details will appear here.
                        </p>

                    </div>
                `;

                return;

            }


            // =========================================
            // 10. DISPLAY DONOR CARDS
            // =========================================

            // Clear Existing Donor Cards
            donorCardsContainer.innerHTML = "";

            // Create a Card for Each Responded Donor
            respondedDonors.forEach(donor => {

                const card = document.createElement("div");

                card.className = "donor-card";

                // Get Donor Image and Response Date
                const imagePath = getDonorImagePath(donor.profile_image);

                const responseDateTime =
                    formatResponseDateTime(donor.responded_at);


                // =========================================
                // DONOR CARD HTML
                // =========================================

                card.innerHTML = `

                    <!-- CANCEL RESPONSE ICON -->

                    <button
                        type="button"
                        class="cancel-response-btn"
                        data-response-id="${escapeHTML(donor.response_id)}"
                        title="Cancel Response"
                        aria-label="Cancel Response"
                    >
                        <i class="fa-solid fa-xmark"></i>
                    </button>


                    <!-- DONOR IMAGE -->

                    <div class="donor-image-container">

                        <img
                            src="${escapeHTML(imagePath)}"
                            alt="Donor Profile"
                            class="donor-image"
                            onerror="this.onerror=null; this.src='../images/default-profile.png';"
                        >

                    </div>


                    <!-- DONOR DETAILS -->

                    <div class="donor-card-content">

                        <h3>
                            ${escapeHTML(donor.full_name)}
                        </h3>


                        <!-- Donor Response Status -->
                        <span class="responded-badge">

                            <i class="fa-solid fa-check-circle"></i>

                            Responded

                        </span>


                        <!-- Donor Blood Group -->
                        <div class="donor-blood-group">

                            ${escapeHTML(donor.blood_group)}

                        </div>


                        <!-- Donor Information -->
                        <div class="donor-info">

                            <p>
                                Age:
                                ${escapeHTML(donor.age)}
                                years
                            </p>

                            <p>

                                <i class="fa-solid fa-location-dot"></i>

                                ${escapeHTML(
                                    donor.town_district || "Not available"
                                )}

                            </p>

                            <p class="response-date-time">

                                <i class="fa-regular fa-clock"></i>

                                <strong>Response:</strong>

                                ${escapeHTML(responseDateTime)}

                            </p>

                        </div>


                        <!-- Donor Card Divider -->
                        <div class="donor-card-divider"></div>


                        <!-- CARD BUTTONS -->

                        <div class="donor-card-buttons">

                            <!-- CONTACT BUTTON -->

                            <button
                                type="button"
                                class="contact-donor-btn"
                                data-donor-id="${escapeHTML(donor.donor_id)}"
                            >

                                <i class="fa-solid fa-comment"></i>

                                Contact

                            </button>


                            <!-- VIEW DETAILS BUTTON -->

                            <button
                                type="button"
                                class="donor-details-btn"
                                data-donor-id="${escapeHTML(donor.donor_id)}"
                            >

                                <i class="fa-solid fa-eye"></i>

                                View Details

                            </button>

                        </div>

                    </div>

                `;


                // Add Donor Card to the Page
                donorCardsContainer.appendChild(card);

            });

        } catch (error) {

            // Handle Donor Loading Errors
            console.error("Available Donors Error:", error);

            respondedDonors = [];

            donorCount.textContent = "0 Donors";

            // Display Error Message
            donorCardsContainer.innerHTML = `

                <div class="empty-state">

                    <div class="empty-icon">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>

                    <h3>Unable to Load Donors</h3>

                    <p>
                        ${escapeHTML(error.message)}
                    </p>

                </div>

            `;

        }

    }


    // =========================================
    // 11. VIEW DETAILS BUTTON
    // =========================================

    // Handle View Details Button Clicks
    document.addEventListener("click", event => {

        const detailsButton = event.target.closest(
            ".donor-details-btn"
        );

        if (!detailsButton) return;

        const donorId = detailsButton.dataset.donorId;

        // Find Selected Donor Record
        const donor = respondedDonors.find(item =>
            String(item.donor_id) === String(donorId)
        );

        if (donor) {

            showDonorDetails(donor);

        } else {

            alert("Unable to find donor details.");

        }

    });


    // =========================================
    // 12. CONTACT DONOR - OPEN CHAT
    // =========================================

    // Handle Contact Donor Button Clicks
    document.addEventListener("click", event => {

        const contactButton = event.target.closest(
            ".contact-donor-btn"
        );

        if (!contactButton) return;

        const donorId = contactButton.dataset.donorId;

        // Check Donor ID
        if (!donorId) {

            alert("Unable to identify this donor.");

            return;

        }

        // Open Chat With Selected Donor
        if (typeof window.openDonorChat === "function") {

            window.openDonorChat(donorId);

        } else {

            console.error("Chat system is not ready.");

            alert("Chat system is not ready. Please try again.");

        }

    });


    // =========================================
    // 13. CANCEL DONOR RESPONSE
    // =========================================

    // Handle Cancel Response Button Clicks
    document.addEventListener("click", async event => {

        const cancelButton = event.target.closest(
            ".cancel-response-btn"
        );

        if (!cancelButton) return;

        const responseId = cancelButton.dataset.responseId;

        // Check Response ID
        if (!responseId) {

            alert("Unable to identify this response.");

            return;

        }


        // CONFIRM CANCELLATION

        const confirmCancel = confirm(
            "Are you sure you want to cancel this donor response?"
        );

        if (!confirmCancel) return;


        try {

            // Disable Button and Display Loading Icon
            cancelButton.disabled = true;

            cancelButton.innerHTML = `
                <i class="fa-solid fa-spinner fa-spin"></i>
            `;


            // Send Cancellation Request to the Server
            const response = await fetch(
                "../php/emergency/cancel_response.php",
                {
                    method: "POST",

                    headers: {
                        "Content-Type": "application/json"
                    },

                    body: JSON.stringify({
                        response_id: responseId
                    })
                }
            );


            const result = await response.json();

            // Check Cancellation Response
            if (!response.ok || !result.success) {

                throw new Error(
                    result.message || "Failed to cancel response."
                );

            }


            // Display Success Message
            alert("Donor response cancelled successfully.");

            // RELOAD DONOR CARDS
            await loadRespondedDonors();

        } catch (error) {

            // Handle Cancellation Errors
            console.error("Cancel Response Error:", error);

            alert(error.message);

            // Restore Cancel Button
            cancelButton.disabled = false;

            cancelButton.innerHTML = `
                <i class="fa-solid fa-xmark"></i>
            `;

        }

    });


    // =========================================
    // 14. INITIAL LOAD
    // =========================================

    // Load Responded Donors When Page Opens
    loadRespondedDonors();

});
