
// =========================================
// DOM ELEMENTS
// =========================================

const donorCardsContainer = document.getElementById("donorCards");
const loadingMessage = document.getElementById("loadingMessage");
const errorMessage = document.getElementById("errorMessage");
const successMessage = document.getElementById("successMessage");


// =========================================
// EDIT DONOR MODAL ELEMENTS
// =========================================

const editDonorModal = document.getElementById("editDonorModal");
const editDonorForm = document.getElementById("editDonorForm");
const closeEditModal = document.getElementById("closeEditModal");
const cancelEditBtn = document.getElementById("cancelEditBtn");


// =========================================
// ESCAPE HTML TO PROTECT DISPLAYED CONTENT
// =========================================

function escapeHTML(value) {

    return String(value ?? "").replace(/[&<>"']/g, function(character) {

        const entities = {
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#39;"
        };

        return entities[character];

    });

}


// =========================================
// FORMAT DONATION AND REGISTRATION DATES
// =========================================

function formatDate(dateString) {

    if (!dateString) return "Not provided";

    const date = new Date(dateString + "T00:00:00");

    if (isNaN(date.getTime())) {
        return escapeHTML(dateString);
    }

    return date.toLocaleDateString("en-GB", {
        day: "2-digit",
        month: "long",
        year: "numeric"
    });

}


// =========================================
// CREATE DONOR CARD
// =========================================

function createDonorCard(donor) {

    // Display Donor Illnesses or Default Message
    const illnesses = donor.illnesses
        ? escapeHTML(donor.illnesses)
        : "None provided";

    // Display First-Time Donor or Previous Donation Information
    const donationInfo = donor.last_donated_date
        ? `
            <strong>Last Donated:</strong>
            ${formatDate(donor.last_donated_date)}
        `
        : `
            <strong>Donation Status:</strong>
            <span class="first-time-donor">
                First-Time Donor
            </span>
        `;

    // Generate Donor Card HTML
    return `

        <div class="donor-card">

            <!-- Donor Profile Image, Name and Blood Group -->
            <div class="donor-card-header">

                <div class="donor-icon">

                    ${
                        donor.profile_image
                            ? `<img src="../${escapeHTML(donor.profile_image)}"
                                alt="${escapeHTML(donor.full_name)}"
                                class="donor-image">`
                            : `<i class="fa-solid fa-user"></i>`
                    }

                </div>

                <div>

                    <h2 class="donor-name">
                        ${escapeHTML(donor.full_name)}
                    </h2>

                    <span class="blood-badge">
                        ${escapeHTML(donor.blood_group)}
                    </span>

                </div>

            </div>


            <!-- Donor Personal and Donation Details -->
            <div class="donor-details">

                <div class="donor-detail">
                    <i class="fa-solid fa-calendar-days"></i>
                    <span>
                        <strong>Age:</strong>
                        ${escapeHTML(donor.age)} years
                    </span>
                </div>


                <div class="donor-detail">
                    <i class="fa-solid fa-weight-scale"></i>
                    <span>
                        <strong>Weight:</strong>
                        ${escapeHTML(donor.weight)} kg
                    </span>
                </div>


                <div class="donor-detail">
                    <i class="fa-solid fa-map-location-dot"></i>
                    <span>
                        <strong>Location:</strong>
                        ${escapeHTML(donor.town_district)}
                    </span>
                </div>


                <div class="donor-detail">
                    <i class="fa-solid fa-calendar-check"></i>
                    <span>
                        ${donationInfo}
                    </span>
                </div>


                <div class="donor-detail">
                    <i class="fa-solid fa-heart-pulse"></i>
                    <span>
                        <strong>Chronic Illnesses / Medications:</strong>
                        ${illnesses}
                    </span>
                </div>

            </div>


            <!-- Donor Card Divider -->
            <hr class="donor-card-divider">


            <!-- Registered Donor Label -->
            <p class="registered-date">
                <i class="fa-solid fa-clock"></i>
                Registered Donor
            </p>


            <!-- Edit and Delete Buttons for Donor Owner -->
            ${
                donor.is_owner
                    ? `

                        <div class="donor-card-actions">

                            <button class="edit-donor-btn"
                                onclick="editDonor(${Number(donor.donor_id)})">

                                <i class="fa-solid fa-pen-to-square"></i>
                                Edit

                            </button>


                            <button class="delete-donor-btn"
                                onclick="deleteDonor(${Number(donor.donor_id)})">

                                <i class="fa-solid fa-trash"></i>
                                Delete

                            </button>

                        </div>

                    `
                    : ""
            }

        </div>

    `;

}


// =========================================
// DISPLAY DONOR CARDS
// =========================================

function displayDonors(donors) {

    // Clear Existing Donor Cards
    donorCardsContainer.innerHTML = "";

    // Display Empty State When No Donors Are Available
    if (donors.length === 0) {

        donorCardsContainer.innerHTML = `

            <div class="empty-state">

                <i class="fa-solid fa-users"></i>

                <h2>No Registered Donors Yet</h2>

                <p>Registered donors will appear here.</p>

            </div>

        `;

        return;

    }

    // Display All Donor Cards
    donors.forEach(function(donor) {

        donorCardsContainer.innerHTML += createDonorCard(donor);

    });

}


// =========================================
// LOAD DONORS FROM DATABASE
// =========================================

async function loadDonors() {

    try {

        // Fetch Registered Donor Records
        const response = await fetch("../php/donors/get_donors.php");

        if (!response.ok) {
            throw new Error("Server error.");
        }

        const data = await response.json();

        // Check API Response
        if (!data.success) {
            throw new Error(data.message || "Unable to load donors.");
        }

        // Display Retrieved Donors
        displayDonors(data.donors);

    } catch (error) {

        // Display Error Message
        errorMessage.textContent =
            "Unable to load registered donors. Please try again later.";

        console.error(error);

    } finally {

        // Hide Loading Message
        loadingMessage.style.display = "none";

    }

}


// =========================================
// LOAD BLOOD GROUP DONOR COUNTS
// =========================================

async function loadBloodGroupCounts() {

    try {

        // Fetch Blood Group Counts from Database
        const response = await fetch("../php/donors/get_blood_counts.php");

        if (!response.ok) {
            throw new Error("Unable to load blood group counts.");
        }

        const data = await response.json();

        // Check API Response
        if (!data.success) {
            throw new Error(data.message || "Unable to load blood group counts.");
        }

        // Update Each Blood Group Count
        Object.entries(data.counts).forEach(function([bloodGroup, count]) {

            const countElement = document.getElementById(`count-${bloodGroup}`);

            if (countElement) {

                countElement.textContent = count;

            }

        });

    } catch (error) {

        console.error("Blood group count error:", error);

    }

}


// =========================================
// EDIT DONOR DETAILS
// =========================================

async function editDonor(donorId) {

    try {

        // Fetch Selected Donor Details
        const response = await fetch(
            `../php/donors/get_donor_for_edit.php?donor_id=${encodeURIComponent(donorId)}`
        );

        const data = await response.json();

        // Check API Response
        if (!response.ok || !data.success) {

            throw new Error(data.message || "Unable to load donor details.");

        }

        const donor = data.donor;


        // Fill the Edit Form with Existing Donor Details
        document.getElementById("editDonorId").value = donor.donor_id;

        document.getElementById("editFullName").value = donor.full_name;

        document.getElementById("editAge").value = donor.age;

        document.getElementById("editBloodGroup").value = donor.blood_group;

        document.getElementById("editWeight").value = donor.weight;

        document.getElementById("editContact").value = donor.contact_number;

        document.getElementById("editNIC").value = donor.nic;

        document.getElementById("editLastDonated").value =
            donor.last_donated_date || "";

        document.getElementById("editLocation").value = donor.town_district;

        document.getElementById("editIllnesses").value = donor.illnesses || "";


        // Open Edit Donor Modal
        editDonorModal.style.display = "flex";


    } catch (error) {

        alert(error.message);

        console.error("Edit error:", error);

    }

}


// =========================================
// CLOSE EDIT DONOR MODAL
// =========================================

function closeEditDonorModal() {

    editDonorModal.style.display = "none";

}


// =========================================
// EDIT MODAL CLOSE BUTTONS
// =========================================

// Close Modal Button
closeEditModal.addEventListener("click", closeEditDonorModal);

// Cancel Edit Button
cancelEditBtn.addEventListener("click", closeEditDonorModal);


// =========================================
// CLOSE MODAL WHEN CLICKING OUTSIDE
// =========================================

editDonorModal.addEventListener("click", function(event) {

    if (event.target === editDonorModal) {

        closeEditDonorModal();

    }

});


// =========================================
// CLOSE MODAL WITH ESCAPE KEY
// =========================================

document.addEventListener("keydown", function(event) {

    if (event.key === "Escape" && editDonorModal.style.display === "flex") {

        closeEditDonorModal();

    }

});


// =========================================
// UPDATE DONOR DETAILS
// =========================================

editDonorForm.addEventListener("submit", async function(event) {

    event.preventDefault();

    const donorId = document.getElementById("editDonorId").value;

    // Prepare Updated Donor Form Data
    const formData = new FormData();


    formData.append("donor_id", donorId);

    formData.append("full_name", document.getElementById("editFullName").value.trim());

    formData.append("age", document.getElementById("editAge").value);

    formData.append("blood_group", document.getElementById("editBloodGroup").value);

    formData.append("weight", document.getElementById("editWeight").value);

    formData.append("contact_number", document.getElementById("editContact").value.trim());

    formData.append("nic", document.getElementById("editNIC").value.trim());

    formData.append("last_donated_date", document.getElementById("editLastDonated").value);

    formData.append("town_district", document.getElementById("editLocation").value.trim());

    formData.append("illnesses", document.getElementById("editIllnesses").value.trim());


    // Get Update Button and Show Loading State
    const updateButton = editDonorForm.querySelector(".save-edit-btn");

    updateButton.disabled = true;

    updateButton.innerHTML =
        '<i class="fa-solid fa-spinner fa-spin"></i> Updating...';


    try {

        // Send Donor Update Request to Backend
        const response = await fetch("../php/donors/update_donor.php", {

            method: "POST",

            body: formData

        });


        const data = await response.json();


        // Check Donor Update Response
        if (!response.ok || !data.success) {

            throw new Error(data.message || "Unable to update donor details.");

        }


        // Display Success Message
        alert("Donor details updated successfully!");


        // Close Edit Modal
        closeEditDonorModal();


        // Reload Donor Cards and Blood Group Counts
        await loadDonors();

        await loadBloodGroupCounts();


    } catch (error) {

        alert(error.message);

        console.error("Update error:", error);


    } finally {

        // Restore Update Button
        updateButton.disabled = false;

        updateButton.innerHTML =
            '<i class="fa-solid fa-floppy-disk"></i> Update Donor';

    }

});


// =========================================
// DELETE DONOR RECORD
// =========================================

async function deleteDonor(donorId) {

    // Confirm Before Deleting Donor Record
    const confirmDelete = confirm(
        "Are you sure you want to delete this donor record?\n\nThis action cannot be undone."
    );

    if (!confirmDelete) {

        return;

    }


    try {

        // Prepare Donor ID for Deletion
        const formData = new FormData();

        formData.append("donor_id", donorId);


        // Send Donor Delete Request to Backend
        const response = await fetch("../php/donors/delete_donor.php", {

            method: "POST",

            body: formData

        });


        const data = await response.json();


        // Check Donor Delete Response
        if (!response.ok || !data.success) {

            throw new Error(data.message || "Unable to delete donor.");

        }


        // Display Success Message
        alert("Donor record deleted successfully!");


        // Reload Donor Cards and Blood Group Counts
        await loadDonors();

        await loadBloodGroupCounts();


    } catch (error) {

        alert(error.message);

        console.error("Delete error:", error);

    }

}


// =========================================
// DISPLAY SUCCESS MESSAGE AFTER REGISTRATION
// =========================================

const urlParams = new URLSearchParams(window.location.search);

if (urlParams.get("registered") === "success") {

    successMessage.style.display = "block";

}


// =========================================
// INITIAL LOAD - DONOR RECORDS AND BLOOD COUNTS
// =========================================

loadDonors();

loadBloodGroupCounts();
