
document.addEventListener("DOMContentLoaded", () => {

    // =========================================
    // 1. GET HTML ELEMENTS
    // =========================================

    const bloodGroupInput = document.getElementById("bloodgroup");
    const districtInput = document.getElementById("location");
    const townInput = document.getElementById("town");
    const searchButton = document.getElementById("searchDonorBtn");

    const matchingDonorsContainer = document.getElementById("matchingDonors");
    const otherDonorsContainer = document.getElementById("otherDistrictDonors");

    const loadingMessage = document.getElementById("searchLoadingMessage");
    const errorMessage = document.getElementById("searchErrorMessage");

    const donorDetailsModal = document.getElementById("donorDetailsModal");


    // Check required elements
    if (
        !bloodGroupInput ||
        !districtInput ||
        !townInput ||
        !searchButton ||
        !matchingDonorsContainer ||
        !otherDonorsContainer ||
        !loadingMessage ||
        !errorMessage ||
        !donorDetailsModal
    ) {
        console.error("Find Donor: Required HTML elements are missing.");
        return;
    }


    // =========================================
    // 2. STORE SEARCH RESULTS
    // =========================================

    window.matchingDonors = [];
    window.otherDistrictDonors = [];


    // =========================================
    // 3. HTML ESCAPE FUNCTION
    // =========================================

    function escapeHTML(value) {

        return String(value ?? "").replace(/[&<>"']/g, character => {

            const replacements = {
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#039;"
            };

            return replacements[character];

        });

    }


    // =========================================
    // 4. GET DONOR IMAGE PATH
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
    // 5. CREATE DONOR CARD
    // =========================================

    function createDonorCard(donor) {

        return `
            <div class="find-donor-card">

                <h3>${escapeHTML(donor.full_name)}</h3>

                <span class="blood-group-badge">
                    ${escapeHTML(donor.blood_group)}
                </span>

                <p>
                    <i class="fa-solid fa-location-dot"></i>
                    ${escapeHTML(donor.town_district)}
                </p>

                <div class="find-donor-card-actions">

                    <button
                        type="button"
                        class="contact-donor-btn"
                        data-donor-id="${escapeHTML(donor.donor_id)}">
                        Contact
                    </button>

                    <button
                        type="button"
                        class="donor-details-btn"
                        data-donor-id="${escapeHTML(donor.donor_id)}">
                        Donor Details
                    </button>

                </div>

            </div>
        `;

    }


    // =========================================
    // 6. DISPLAY DONOR CARDS
    // =========================================

    function displayDonors(donors, container) {

        if (!Array.isArray(donors) || donors.length === 0) {
            container.innerHTML = "";
            return;
        }

        container.innerHTML = donors.map(createDonorCard).join("");

    }


    // =========================================
    // 7. SHOW DONOR DETAILS POPUP
    // =========================================

    function showDonorDetails(donor) {

        const imagePath = getDonorImagePath(donor.profile_image);

        donorDetailsModal.innerHTML = `

            <div class="donor-details-content">

                <button
                    type="button"
                    class="donor-details-close"
                    aria-label="Close">
                    &times;
                </button>

                <h2>Donor Details</h2>

                <div class="registered-donor-badge">
                    <i class="fa-solid fa-circle-check"></i>
                    Registered Donor
                </div>

                <img
                    class="donor-detail-image"
                    src="${escapeHTML(imagePath)}"
                    alt="Donor profile image"
                    onerror="this.onerror=null;this.src='../images/default-profile.png';"
                >

                <div class="donor-detail-item">
                    <i class="fa-solid fa-user"></i>
                    <strong>Name:</strong>
                    ${escapeHTML(donor.full_name)}
                </div>

                <div class="donor-detail-item">
                    <i class="fa-solid fa-droplet"></i>
                    <strong>Blood Group:</strong>
                    ${escapeHTML(donor.blood_group)}
                </div>

                <div class="donor-detail-item">
                    <i class="fa-solid fa-calendar"></i>
                    <strong>Age:</strong>
                    ${escapeHTML(donor.age)}
                </div>

                <div class="donor-detail-item">
                    <i class="fa-solid fa-weight-scale"></i>
                    <strong>Weight:</strong>
                    ${escapeHTML(donor.weight)} kg
                </div>

                <div class="donor-detail-item">
                    <i class="fa-solid fa-location-dot"></i>
                    <strong>Location:</strong>
                    ${escapeHTML(donor.town_district)}
                </div>

                <div class="donor-detail-item">
                    <i class="fa-solid fa-calendar-check"></i>
                    <strong>Last Donated Date:</strong>
                    ${escapeHTML(donor.last_donated_date || "Not specified")}
                </div>

                <div class="donor-detail-item">
                    <i class="fa-solid fa-notes-medical"></i>
                    <strong>Illnesses:</strong>
                    ${escapeHTML(donor.illnesses || "Not specified")}
                </div>

            </div>

        `;

        donorDetailsModal.classList.add("active");

    }


    // =========================================
    // 8. CLOSE DONOR DETAILS POPUP
    // =========================================

    donorDetailsModal.addEventListener("click", event => {

        if (
            event.target === donorDetailsModal ||
            event.target.closest(".donor-details-close")
        ) {
            donorDetailsModal.classList.remove("active");
        }

    });


    // Close donor details popup using Escape key
    document.addEventListener("keydown", event => {

        if (event.key === "Escape") {
            donorDetailsModal.classList.remove("active");
        }

    });


    // =========================================
    // 9. HANDLE DONOR DETAILS BUTTON
    // =========================================

    document.addEventListener("click", event => {

        const detailsButton = event.target.closest(".donor-details-btn");

        if (!detailsButton) return;

        const donorId = detailsButton.dataset.donorId;

        const allDonors = [
            ...window.matchingDonors,
            ...window.otherDistrictDonors
        ];

        const donor = allDonors.find(item =>
            String(item.donor_id) === String(donorId)
        );

        if (donor) {
            showDonorDetails(donor);
        }

    });


    // =========================================
    // 10. CONTACT DONOR - OPEN CHAT
    // =========================================

    document.addEventListener("click", event => {

        const contactButton = event.target.closest(".contact-donor-btn");

        if (!contactButton) return;

        const donorId = contactButton.dataset.donorId;

        if (typeof window.openDonorChat === "function") {

            window.openDonorChat(donorId);

        } else {

            console.error("Chat component is not ready.");

            alert("Chat system is not ready. Please try again.");

        }

    });


    // =========================================
    // 11. SEARCH DONORS
    // =========================================

    searchButton.addEventListener("click", async () => {

        // Get search input values
        const bloodGroup = bloodGroupInput.value.trim();
        const district = districtInput.value.trim();
        const town = townInput.value.trim();


        // Clear previous search results and messages
        matchingDonorsContainer.innerHTML = "";
        otherDonorsContainer.innerHTML = "";

        loadingMessage.textContent = "";
        errorMessage.textContent = "";

        window.matchingDonors = [];
        window.otherDistrictDonors = [];


        // =====================================
        // 11.1 VALIDATE SEARCH INPUTS
        // =====================================

        if (!bloodGroup || !district || !town) {

            errorMessage.textContent =
                "Please select a blood group, district and enter a town.";

            return;

        }


        // Display loading message and disable search button
        loadingMessage.textContent = "Searching for donors...";

        searchButton.disabled = true;


        // =====================================
        // 11.2 SEND SEARCH REQUEST TO PHP
        // =====================================

        try {

            const response = await fetch(
                "../php/donors/search_donors.php",
                {
                    method: "POST",

                    headers: {
                        "Content-Type": "application/json"
                    },

                    body: JSON.stringify({
                        blood_group: bloodGroup,
                        district: district,
                        town: town
                    })
                }
            );


            // =====================================
            // 11.3 READ SERVER RESPONSE
            // =====================================

            const responseText = await response.text();

            let data;

            try {
                data = JSON.parse(responseText);
            } catch {
                console.error("Invalid PHP response:", responseText);
                throw new Error("Invalid server response. Please check the PHP file.");
            }


            // =====================================
            // 11.4 CHECK SEARCH RESPONSE
            // =====================================

            if (!response.ok || !data.success) {

                throw new Error(
                    data.message || "Unable to search donors."
                );

            }


            // =====================================
            // 11.5 STORE DONOR SEARCH RESULTS
            // =====================================

            window.matchingDonors = Array.isArray(data.matching_donors)
                ? data.matching_donors
                : [];

            window.otherDistrictDonors = Array.isArray(data.other_donors)
                ? data.other_donors
                : [];


            // =====================================
            // 11.6 DISPLAY MATCHING DONORS
            // =====================================

            displayDonors(
                window.matchingDonors,
                matchingDonorsContainer
            );


            // =====================================
            // 11.7 DISPLAY OTHER DONORS
            // =====================================

            displayDonors(
                window.otherDistrictDonors,
                otherDonorsContainer
            );


            // =====================================
            // 11.8 DISPLAY MATCHING DONOR MESSAGE
            // =====================================

            if (window.matchingDonors.length === 0) {

                loadingMessage.textContent =
                    "No donors found matching your blood group and town. Other donors in the selected district are shown below.";

            } else {

                loadingMessage.textContent =
                    window.matchingDonors.length +
                    " matching donor(s) found.";

            }


            // =====================================
            // 11.9 DISPLAY OTHER DONOR MESSAGE
            // =====================================

            if (window.otherDistrictDonors.length === 0) {

                otherDonorsContainer.innerHTML = `
                    <p class="results-status">
                        No other donors found in this district.
                    </p>
                `;

            }


        } catch (error) {

            // Handle donor search errors
            console.error("Donor search error:", error);

            errorMessage.textContent =
                error.message || "Something went wrong. Please try again.";

            loadingMessage.textContent = "";


        } finally {

            // Re-enable search button after completing the request
            searchButton.disabled = false;

        }

    });


});
