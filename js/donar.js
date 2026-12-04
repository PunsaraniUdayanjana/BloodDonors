
// =========================================
// DONOR REGISTRATION FORM
// =========================================

const donorForm = document.getElementById("donorForm");


// =========================================
// 1. PROFILE IMAGE PREVIEW
// =========================================

const profileImageInput = document.getElementById("profile_image");
const imagePreview = document.getElementById("imagePreview");

profileImageInput.addEventListener("change", function () {

    const file = this.files[0];

    if (file) {

        // Validate selected image file
        if (!file.type.startsWith("image/")) {
            alert("Please select a valid image.");
            this.value = "";
            return;
        }

        // Read and display selected image
        const reader = new FileReader();

        reader.onload = function (event) {

            imagePreview.innerHTML = `
                <img src="${event.target.result}" alt="Profile Preview">
            `;

        };

        reader.readAsDataURL(file);

    }

});


// =========================================
// 2. PREVIOUS DONATION SELECTION
// =========================================

const donatedBefore = document.getElementById("donated_before");

const dateContainer = document.getElementById("last-donated-date-container");

const dateInput = document.getElementById("last_donated_date");


// Initially hide and disable the date field
dateInput.disabled = true;


// Show or hide the last donated date field
donatedBefore.addEventListener("change", function () {

    if (this.value === "yes") {

        // Show last donated date
        dateContainer.style.display = "list-item";

        dateInput.disabled = false;
        dateInput.required = true;

    } else {

        // Hide last donated date
        dateContainer.style.display = "none";

        dateInput.disabled = true;
        dateInput.required = false;

        // Clear previously selected date
        dateInput.value = "";

    }

});


// =========================================
// 3. DONOR FORM VALIDATION
// =========================================

donorForm.addEventListener("submit", function (event) {

    event.preventDefault();


    // Get input values
    const name = document.querySelector(".name").value.trim();

    const age = Number(document.querySelector(".age").value);

    const contactNumber = document.querySelector(".contact-number").value.trim();

    const bloodGroup = document.querySelector(".group").value.trim().toUpperCase();

    const weight = Number(document.querySelector(".weight").value);

    const nic = document.querySelector(".nic").value.trim();

    const town = document.querySelector(".town").value.trim();

    const donationStatus = donatedBefore.value;

    const date = dateInput.value;


    // =====================================
    // 3.1 CHECK EMPTY REQUIRED FIELDS
    // =====================================

    if (
        !name ||
        !age ||
        !contactNumber ||
        !bloodGroup ||
        !weight ||
        !nic ||
        !town ||
        !donationStatus
    ) {

        alert("Please fill in all required fields.");
        return;

    }


    // =====================================
    // 3.2 CHECK AGE
    // =====================================

    if (!Number.isInteger(age) || age < 18 || age > 60) {

        alert("Age must be between 18 and 60.");
        return;

    }


    // =====================================
    // 3.3 CHECK WEIGHT
    // =====================================

    if (weight < 50) {

        alert("Weight must be at least 50 kg.");
        return;

    }


    // =====================================
    // 3.4 CHECK BLOOD GROUP
    // =====================================

    const validGroups = [
        "A+", "A-",
        "B+", "B-",
        "AB+", "AB-",
        "O+", "O-"
    ];

    if (!validGroups.includes(bloodGroup)) {

        alert("Please enter a valid blood group.");
        return;

    }


    // =====================================
    // 3.5 CHECK NIC
    // =====================================

    const nicPattern = /^([0-9]{9}[vVxX]|[0-9]{12})$/;

    if (!nicPattern.test(nic)) {

        alert("Please enter a valid NIC number.");
        return;

    }


    // =====================================
    // 3.6 CHECK CONTACT NUMBER
    // =====================================

    const phonePattern = /^(?:0|\+94)?7[0-9]{8}$/;

    if (!phonePattern.test(contactNumber)) {

        alert("Please enter a valid Sri Lankan mobile number.");
        return;

    }


    // =====================================
    // 3.7 CHECK LAST DONATED DATE
    // =====================================

    if (donationStatus === "yes") {

        // Date is required if donated before
        if (!date) {

            alert("Please enter your last donated date.");
            return;

        }

        const donatedDate = new Date(date + "T00:00:00");

        const today = new Date();

        today.setHours(0, 0, 0, 0);


        // Check future date
        if (donatedDate > today) {

            alert("Last donated date cannot be in the future.");
            return;

        }


        // Calculate date 3 months ago
        const threeMonthsAgo = new Date(today);

        threeMonthsAgo.setMonth(
            threeMonthsAgo.getMonth() - 3
        );


        // Check 3-month gap
        if (donatedDate > threeMonthsAgo) {

            alert(
                "You must wait at least 3 months after your last blood donation."
            );

            return;

        }

    }


    // =====================================
    // 3.8 CHECK DONOR ELIGIBILITY AGREEMENT
    // =====================================

    const agreement = document.getElementById("eligibility_agreement");

    if (!agreement.checked) {

        alert("Please agree to the donor eligibility information.");
        return;

    }


    // =====================================
    // 3.9 SUBMIT FORM TO PHP BACKEND
    // =====================================

    donorForm.submit();

});
