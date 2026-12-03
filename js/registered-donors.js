
// DOM Elements
const donorCardsContainer = document.getElementById("donorCards");
const loadingMessage = document.getElementById("loadingMessage");
const errorMessage = document.getElementById("errorMessage");
const successMessage = document.getElementById("successMessage");

// Edit Modal Elements
const editDonorModal = document.getElementById("editDonorModal");
const editDonorForm = document.getElementById("editDonorForm");
const closeEditModal = document.getElementById("closeEditModal");
const cancelEditBtn = document.getElementById("cancelEditBtn");


// Escape HTML to protect displayed content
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


// Format dates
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


// Create donor card
function createDonorCard(donor) {

    const illnesses = donor.illnesses
        ? escapeHTML(donor.illnesses)
        : "None provided";

    // First-Time Donor / Previous Donor display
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

    return `

        <div class="donor-card">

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


            <hr class="donor-card-divider">


            <p class="registered-date">
                <i class="fa-solid fa-clock"></i>
                Registered Donor
            </p>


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


// Display donor cards
function displayDonors(donors) {

    donorCardsContainer.innerHTML = "";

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

    donors.forEach(function(donor) {

        donorCardsContainer.innerHTML += createDonorCard(donor);

    });

}


// Load donors from database
async function loadDonors() {

    try {

        const response = await fetch("../php/donors/get_donors.php");

        if (!response.ok) {
            throw new Error("Server error.");
        }

        const data = await response.json();

        if (!data.success) {
            throw new Error(data.message || "Unable to load donors.");
        }

        displayDonors(data.donors);

    } catch (error) {

        errorMessage.textContent =
            "Unable to load registered donors. Please try again later.";

        console.error(error);

    } finally {

        loadingMessage.style.display = "none";

    }

}


// Load blood group donor counts
async function loadBloodGroupCounts() {

    try {

        const response = await fetch("../php/donors/get_blood_counts.php");

        if (!response.ok) {
            throw new Error("Unable to load blood group counts.");
        }

        const data = await response.json();

        if (!data.success) {
            throw new Error(data.message || "Unable to load blood group counts.");
        }

        // Update each blood group count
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


// Open Edit Modal and load donor details
async function editDonor(donorId) {

    try {

        const response = await fetch(
            `../php/donors/get_donor_for_edit.php?donor_id=${encodeURIComponent(donorId)}`
        );

        const data = await response.json();

        if (!response.ok || !data.success) {

            throw new Error(data.message || "Unable to load donor details.");

        }

        const donor = data.donor;


        // Fill the edit form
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


        // Open modal
        editDonorModal.style.display = "flex";


    } catch (error) {

        alert(error.message);

        console.error("Edit error:", error);

    }

}


// Close Edit Modal
function closeEditDonorModal() {

    editDonorModal.style.display = "none";

}


// Close modal buttons
closeEditModal.addEventListener("click", closeEditDonorModal);

cancelEditBtn.addEventListener("click", closeEditDonorModal);


// Close modal when clicking outside
editDonorModal.addEventListener("click", function(event) {

    if (event.target === editDonorModal) {

        closeEditDonorModal();

    }

});


// Close modal with Escape key
document.addEventListener("keydown", function(event) {

    if (event.key === "Escape" && editDonorModal.style.display === "flex") {

        closeEditDonorModal();

    }

});


// Update donor details
editDonorForm.addEventListener("submit", async function(event) {

    event.preventDefault();

    const donorId = document.getElementById("editDonorId").value;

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


    const updateButton = editDonorForm.querySelector(".save-edit-btn");

    updateButton.disabled = true;

    updateButton.innerHTML =
        '<i class="fa-solid fa-spinner fa-spin"></i> Updating...';


    try {

        const response = await fetch("../php/donors/update_donor.php", {

            method: "POST",

            body: formData

        });


        const data = await response.json();


        if (!response.ok || !data.success) {

            throw new Error(data.message || "Unable to update donor details.");

        }


        alert("Donor details updated successfully!");


        closeEditDonorModal();


        // Reload donor cards and blood counts
        await loadDonors();

        await loadBloodGroupCounts();


    } catch (error) {

        alert(error.message);

        console.error("Update error:", error);


    } finally {

        updateButton.disabled = false;

        updateButton.innerHTML =
            '<i class="fa-solid fa-floppy-disk"></i> Update Donor';

    }

});


// Delete donor
async function deleteDonor(donorId) {

    const confirmDelete = confirm(
        "Are you sure you want to delete this donor record?\n\nThis action cannot be undone."
    );

    if (!confirmDelete) {

        return;

    }


    try {

        const formData = new FormData();

        formData.append("donor_id", donorId);


        const response = await fetch("../php/donors/delete_donor.php", {

            method: "POST",

            body: formData

        });


        const data = await response.json();


        if (!response.ok || !data.success) {

            throw new Error(data.message || "Unable to delete donor.");

        }


        alert("Donor record deleted successfully!");


        // Reload donor cards and blood counts
        await loadDonors();

        await loadBloodGroupCounts();


    } catch (error) {

        alert(error.message);

        console.error("Delete error:", error);

    }

}


// Display success message after registration
const urlParams = new URLSearchParams(window.location.search);

if (urlParams.get("registered") === "success") {

    successMessage.style.display = "block";

}


// Load donor records and blood counts
loadDonors();

loadBloodGroupCounts();
