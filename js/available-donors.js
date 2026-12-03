
document.addEventListener("DOMContentLoaded", () => {

    // =========================================
    // 1. GET HTML ELEMENTS
    // =========================================

    const donorCardsContainer =
        document.getElementById("donorCardsContainer");

    const donorCount =
        document.getElementById("donorCount");

    if (!donorCardsContainer || !donorCount) {
        return;
    }


    // =========================================
    // 2. HTML ESCAPE FUNCTION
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
    // 3. FORMAT RESPONSE DATE & TIME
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
    // 4. LOAD RESPONDED DONORS
    // =========================================

    async function loadRespondedDonors() {

        try {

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

            const response = await fetch(
                "../php/emergency/get_responses.php"
            );

            const result = await response.json();

            if (!response.ok || !result.success) {

                throw new Error(
                    result.message || "Failed to load donors."
                );

            }

            donorCount.textContent = `${result.count} Donors`;


            // =========================================
            // 5. CHECK DONOR RECORDS
            // =========================================

            if (!result.donors || result.donors.length === 0) {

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
            // 6. DISPLAY DONOR CARDS
            // =========================================

            donorCardsContainer.innerHTML = "";

            result.donors.forEach(donor => {

                const card = document.createElement("div");

                card.className = "donor-card";

                const imagePath = donor.profile_image
                    ? `../${donor.profile_image}`
                    : "../images/default-profile.png";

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


                        <span class="responded-badge">

                            <i class="fa-solid fa-check-circle"></i>

                            Responded

                        </span>


                        <div class="donor-blood-group">

                            ${escapeHTML(donor.blood_group)}

                        </div>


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


                donorCardsContainer.appendChild(card);

            });

        } catch (error) {

            console.error("Available Donors Error:", error);

            donorCount.textContent = "0 Donors";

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
    // 7. CONTACT DONOR - OPEN CHAT
    // =========================================

    document.addEventListener("click", event => {

        const contactButton = event.target.closest(
            ".contact-donor-btn"
        );

        if (!contactButton) return;

        const donorId = contactButton.dataset.donorId;

        if (!donorId) {

            alert("Unable to identify this donor.");

            return;

        }

        if (typeof window.openDonorChat === "function") {

            window.openDonorChat(donorId);

        } else {

            console.error("Chat system is not ready.");

            alert("Chat system is not ready. Please try again.");

        }

    });


    // =========================================
    // 8. CANCEL DONOR RESPONSE
    // =========================================

    document.addEventListener("click", async event => {

        const cancelButton = event.target.closest(
            ".cancel-response-btn"
        );

        if (!cancelButton) return;

        const responseId = cancelButton.dataset.responseId;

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

            cancelButton.disabled = true;

            cancelButton.innerHTML = `
                <i class="fa-solid fa-spinner fa-spin"></i>
            `;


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

            if (!response.ok || !result.success) {

                throw new Error(
                    result.message || "Failed to cancel response."
                );

            }


            alert("Donor response cancelled successfully.");

            // RELOAD DONOR CARDS

            await loadRespondedDonors();

        } catch (error) {

            console.error("Cancel Response Error:", error);

            alert(error.message);

            cancelButton.disabled = false;

            cancelButton.innerHTML = `
                <i class="fa-solid fa-xmark"></i>
            `;

        }

    });


    // =========================================
    // 9. INITIAL LOAD
    // =========================================

    loadRespondedDonors();

});
