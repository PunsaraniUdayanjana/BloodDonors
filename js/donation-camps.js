
document.addEventListener("DOMContentLoaded", () => {

    // =====================================
    // 1. DOM ELEMENTS
    // =====================================

    const donationCampsForm = document.getElementById("donationCampsForm");
    const campPoster = document.getElementById("campPoster");
    const posterPreview = document.getElementById("posterPreview");
    const posterPlaceholder = document.getElementById("posterPlaceholder");

    const campPostsContainer = document.getElementById("campPostsContainer");

    const posterModal = document.getElementById("posterModal");
    const modalPosterImage = document.getElementById("modalPosterImage");
    const closePosterModal = document.getElementById("closePosterModal");

    const campNotification = document.getElementById("campNotification");
    const publishCampBtn = document.getElementById("publishCampBtn");


    // =====================================
    // 2. EDIT STATE
    // =====================================

    let editingPostId = null;


    // =====================================
    // 3. NOTIFICATION
    // =====================================

    function showNotification(message, type = "success") {

        if (!campNotification) {
            alert(message);
            return;
        }

        campNotification.textContent = message;
        campNotification.className = "camp-notification show " + type;

        setTimeout(() => {
            campNotification.classList.remove("show");
        }, 3500);
    }


    // =====================================
    // 4. HTML ESCAPE
    // =====================================

    function escapeHTML(value) {

        return String(value ?? "").replace(/[&<>"']/g, char => {

            const entities = {
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#039;"
            };

            return entities[char];
        });
    }


    // =====================================
    // 5. RESET FORM
    // =====================================

    function resetCampForm() {

        donationCampsForm.reset();

        editingPostId = null;

        if (posterPreview) {
            posterPreview.src = "";
            posterPreview.style.display = "none";
        }

        if (posterPlaceholder) {
            posterPlaceholder.style.display = "block";
        }

        if (campPoster) {
            campPoster.required = true;
        }

        if (publishCampBtn) {
            publishCampBtn.disabled = false;
            publishCampBtn.innerHTML =
                '<i class="fa-solid fa-paper-plane"></i> Post';
        }
    }


    // =====================================
    // 6. POSTER PREVIEW
    // =====================================

    if (campPoster) {

        campPoster.addEventListener("change", () => {

            const file = campPoster.files[0];

            if (!file) return;

            // Validate poster file type
            const allowedTypes = [
                "image/jpeg",
                "image/png",
                "image/webp"
            ];

            if (!allowedTypes.includes(file.type)) {

                showNotification(
                    "Please select a JPG, PNG or WEBP image.",
                    "error"
                );

                campPoster.value = "";
                return;
            }

            // Validate poster file size
            if (file.size > 5 * 1024 * 1024) {

                showNotification(
                    "Poster image must be less than 5MB.",
                    "error"
                );

                campPoster.value = "";
                return;
            }

            // Display selected poster preview
            const reader = new FileReader();

            reader.onload = (event) => {

                if (posterPreview) {
                    posterPreview.src = event.target.result;
                    posterPreview.style.display = "block";
                }

                if (posterPlaceholder) {
                    posterPlaceholder.style.display = "none";
                }
            };

            reader.readAsDataURL(file);
        });
    }


    // =====================================
    // 7. CREATE / UPDATE CAMP
    // =====================================

    if (donationCampsForm) {

        donationCampsForm.addEventListener("submit", async (event) => {

            event.preventDefault();

            const isEditing = editingPostId !== null;

            // Validate poster
            if (!isEditing && (!campPoster || !campPoster.files[0])) {

                showNotification(
                    "Please select a camp poster.",
                    "error"
                );

                return;
            }

            // Create FormData
            const formData = new FormData();

            formData.append(
                "campName",
                donationCampsForm.querySelector('[name="campName"]').value.trim()
            );

            formData.append(
                "organizerName",
                donationCampsForm.querySelector('[name="organizerName"]').value.trim()
            );

            formData.append(
                "contactNumber",
                donationCampsForm.querySelector('[name="contactNumber"]').value.trim()
            );

            formData.append(
                "campDate",
                donationCampsForm.querySelector('[name="campDate"]').value
            );

            formData.append(
                "campTime",
                donationCampsForm.querySelector('[name="campTime"]').value
            );

            formData.append(
                "campLocation",
                donationCampsForm.querySelector('[name="campLocation"]').value.trim()
            );

            formData.append(
                "campDescription",
                donationCampsForm.querySelector('[name="campDescription"]').value.trim()
            );

            // Append poster
            if (campPoster && campPoster.files.length > 0) {

                formData.append(
                    "campPoster",
                    campPoster.files[0]
                );
            }

            // Set API URL for create or update
            let apiURL = "../php/donation-camps/create_camp.php";

            if (isEditing) {

                apiURL = "../php/donation-camps/update_camp.php";

                formData.append("camp_id", editingPostId);
            }

            // Debugging
            console.log("Submitting camp form...");
            console.log("Selected Poster:", campPoster ? campPoster.files[0] : null);
            console.log("FormData Poster:", formData.get("campPoster"));
            console.log("All FormData:", [...formData.entries()]);

            // Send request to PHP backend
            try {

                if (publishCampBtn) {
                    publishCampBtn.disabled = true;

                    publishCampBtn.textContent = isEditing
                        ? "Updating..."
                        : "Publishing...";
                }

                const response = await fetch(apiURL, {
                    method: "POST",
                    body: formData
                });

                const responseText = await response.text();

                console.log("PHP Response:", responseText);

                let data;

                try {
                    data = JSON.parse(responseText);
                } catch (error) {
                    throw new Error(
                        "PHP returned an invalid response. Check PHP errors."
                    );
                }

                if (!response.ok || !data.success) {

                    throw new Error(
                        data.message || "Unable to save camp post."
                    );
                }

                showNotification(
                    data.message || "Camp saved successfully!",
                    "success"
                );

                resetCampForm();

                await loadCampPosts();

            } catch (error) {

                console.error("Camp save error:", error);

                showNotification(
                    error.message || "Something went wrong.",
                    "error"
                );

                if (publishCampBtn) {
                    publishCampBtn.disabled = false;

                    publishCampBtn.textContent = isEditing
                        ? "Update Camp"
                        : "Post";
                }
            }
        });
    }


    // =====================================
    // 8. LOAD CAMP POSTS
    // =====================================

    async function loadCampPosts() {

        if (!campPostsContainer) return;

        // Display loading message
        campPostsContainer.innerHTML = `
            <p class="loading-message">
                Loading donation camps...
            </p>
        `;

        try {

            const response = await fetch(
                "../php/donation-camps/get_camps.php"
            );

            const responseText = await response.text();

            let data;

            try {
                data = JSON.parse(responseText);
            } catch (error) {
                throw new Error("Invalid response from get_camps.php");
            }

            if (!response.ok || !data.success) {
                throw new Error(
                    data.message || "Unable to load camp posts."
                );
            }

            // Display retrieved camp posts
            renderCampPosts(data.camps || []);


            // =====================================
            // 8.1 OPEN CAMP POST FROM NOTIFICATION
            // =====================================

            const targetId = window.location.hash.substring(1);

            if (targetId.startsWith("camp-post-")) {

                requestAnimationFrame(() => {

                    const targetPost = document.getElementById(targetId);

                    if (targetPost) {

                        targetPost.scrollIntoView({
                            behavior: "smooth",
                            block: "center"
                        });

                        targetPost.classList.add("highlight-camp-post");

                        setTimeout(() => {
                            targetPost.classList.remove("highlight-camp-post");
                        }, 3000);

                    } else {

                        console.warn(
                            "Notification camp post not found:",
                            targetId
                        );
                    }
                });
            }

        } catch (error) {

            console.error("Camp loading error:", error);

            // Display error message
            campPostsContainer.innerHTML = `
                <p class="error-message">
                    Unable to load donation camp posts.
                    Please try again.
                </p>
            `;
        }
    }


    // =====================================
    // 9. RENDER CAMP POSTS
    // =====================================

    function renderCampPosts(camps) {

        if (!campPostsContainer) return;

        // Display message when no camp posts are available
        if (camps.length === 0) {

            campPostsContainer.innerHTML = `
                <p class="no-camps-message">
                    No donation camp posts available yet.
                </p>
            `;

            return;
        }

        // Generate HTML for all camp posts
        campPostsContainer.innerHTML = camps.map(camp => {

            const campId = Number(camp.camp_id);
            const isOwner = Number(camp.is_owner) === 1;

            const posterImage = escapeHTML(camp.poster_image);

            return `
                <div class="camp-post" id="camp-post-${campId}">

                    <img
                        src="${posterImage}"
                        alt="${escapeHTML(camp.camp_name)}"
                        class="camp-post-poster"
                        data-poster="${posterImage}"
                        loading="lazy"
                    >

                    <div class="camp-post-details">

                        <h3>${escapeHTML(camp.camp_name)}</h3>

                        <p>
                            <i class="fas fa-user"></i>
                            <strong>Organizer:</strong>
                            ${escapeHTML(camp.organizer_name)}
                        </p>

                        <p>
                            <i class="fas fa-phone"></i>
                            <strong>Contact:</strong>
                            ${escapeHTML(camp.contact_number)}
                        </p>

                        <p>
                            <i class="fas fa-calendar"></i>
                            <strong>Date:</strong>
                            ${escapeHTML(camp.camp_date)}
                        </p>

                        <p>
                            <i class="fas fa-clock"></i>
                            <strong>Time:</strong>
                            ${escapeHTML(
                                String(camp.camp_time || "").substring(0, 5)
                            )}
                        </p>

                        <p>
                            <i class="fas fa-map-marker-alt"></i>
                            <strong>Location:</strong>
                            ${escapeHTML(camp.location)}
                        </p>

                        <p>
                            <i class="fas fa-info-circle"></i>
                            <strong>Description:</strong>
                            ${escapeHTML(camp.description)}
                        </p>

                    </div>

                    ${
                        isOwner
                            ? `
                                <div class="camp-post-actions">

                                    <button
                                        type="button"
                                        class="edit-camp-btn"
                                        data-id="${campId}"
                                    >
                                        <i class="fas fa-edit"></i>
                                        Edit
                                    </button>

                                    <button
                                        type="button"
                                        class="delete-camp-btn"
                                        data-id="${campId}"
                                    >
                                        <i class="fas fa-trash"></i>
                                        Delete
                                    </button>

                                </div>
                            `
                            : ""
                    }

                </div>
            `;

        }).join("");
    }


    // =====================================
    // 10. CAMP POST ACTIONS
    // =====================================

    if (campPostsContainer) {

        campPostsContainer.addEventListener("click", async (event) => {

            // =====================================
            // 10.1 OPEN POSTER MODAL
            // =====================================

            const poster = event.target.closest(".camp-post-poster");

            if (poster) {

                if (posterModal && modalPosterImage) {

                    modalPosterImage.src = poster.dataset.poster;

                    posterModal.classList.add("show");
                }

                return;
            }


            // =====================================
            // 10.2 EDIT CAMP
            // =====================================

            const editButton = event.target.closest(".edit-camp-btn");

            if (editButton) {

                const campId = Number(editButton.dataset.id);

                try {

                    editButton.disabled = true;

                    const response = await fetch(
                        "../php/donation-camps/get_camps.php",
                        {
                            cache: "no-store"
                        }
                    );

                    const responseText = await response.text();

                    console.log("Get Camps Response:", responseText);

                    let data;

                    try {
                        data = JSON.parse(responseText);
                    } catch (error) {
                        throw new Error("Invalid JSON response from get_camps.php");
                    }

                    if (!response.ok || !data.success) {
                        throw new Error(
                            data.message || "Unable to retrieve camp details."
                        );
                    }

                    const camp = data.camps.find(
                        item => Number(item.camp_id) === campId
                    );

                    if (!camp || Number(camp.is_owner) !== 1) {
                        throw new Error("You cannot edit this camp post.");
                    }

                    if (!donationCampsForm) {
                        throw new Error("Donation camp form was not found.");
                    }

                    // Fill form fields with existing camp details
                    donationCampsForm.querySelector('[name="campName"]').value =
                        camp.camp_name || "";

                    donationCampsForm.querySelector('[name="organizerName"]').value =
                        camp.organizer_name || "";

                    donationCampsForm.querySelector('[name="contactNumber"]').value =
                        camp.contact_number || "";

                    donationCampsForm.querySelector('[name="campDate"]').value =
                        camp.camp_date || "";

                    donationCampsForm.querySelector('[name="campTime"]').value =
                        String(camp.camp_time || "").substring(0, 5);

                    donationCampsForm.querySelector('[name="campLocation"]').value =
                        camp.location || "";

                    donationCampsForm.querySelector('[name="campDescription"]').value =
                        camp.description || "";

                    // Enable edit mode
                    editingPostId = campId;

                    // Poster is optional during editing
                    if (campPoster) {
                        campPoster.required = false;
                        campPoster.value = "";
                    }

                    // Display existing poster
                    if (posterPreview) {
                        posterPreview.src = camp.poster_image || "";
                        posterPreview.style.display = "block";
                    }

                    if (posterPlaceholder) {
                        posterPlaceholder.style.display = "none";
                    }

                    // Update submit button for editing
                    if (publishCampBtn) {
                        publishCampBtn.innerHTML =
                            '<i class="fa-solid fa-pen"></i> Update Camp';
                    }

                    // Scroll to the camp form
                    donationCampsForm.scrollIntoView({
                        behavior: "smooth",
                        block: "center"
                    });

                    showNotification(
                        "Edit your camp details and click Update Camp.",
                        "success"
                    );

                } catch (error) {

                    console.error("Edit error:", error);

                    showNotification(error.message, "error");

                } finally {

                    editButton.disabled = false;
                }

                return;
            }


            // =====================================
            // 10.3 DELETE CAMP
            // =====================================

            const deleteButton = event.target.closest(".delete-camp-btn");

            if (deleteButton) {

                const campId = Number(deleteButton.dataset.id);

                // Confirm camp post deletion
                if (!confirm(
                    "Are you sure you want to delete this donation camp post?"
                )) {
                    return;
                }

                try {

                    deleteButton.disabled = true;
                    deleteButton.textContent = "Deleting...";

                    // Prepare camp ID for deletion
                    const formData = new FormData();

                    formData.append("camp_id", campId);

                    // Send delete request to PHP backend
                    const response = await fetch(
                        "../php/donation-camps/delete_camp.php",
                        {
                            method: "POST",
                            body: formData
                        }
                    );

                    const data = await response.json();

                    if (!response.ok || !data.success) {
                        throw new Error(
                            data.message || "Unable to delete camp."
                        );
                    }

                    // Reset form if the deleted camp is being edited
                    if (editingPostId === campId) {
                        resetCampForm();
                    }

                    showNotification(
                        data.message || "Camp deleted successfully.",
                        "success"
                    );

                    // Refresh camp posts
                    await loadCampPosts();

                } catch (error) {

                    console.error("Delete error:", error);

                    showNotification(error.message, "error");

                    deleteButton.disabled = false;
                    deleteButton.textContent = "Delete";
                }
            }

        });
    }


    // =====================================
    // 11. POSTER MODAL CLOSE
    // =====================================

    if (closePosterModal && posterModal) {

        closePosterModal.addEventListener("click", () => {
            posterModal.classList.remove("show");
        });
    }

    // Close modal when clicking outside the poster
    if (posterModal) {

        posterModal.addEventListener("click", (event) => {

            if (event.target === posterModal) {
                posterModal.classList.remove("show");
            }
        });
    }


    // =====================================
    // 12. ESCAPE KEY
    // =====================================

    document.addEventListener("keydown", (event) => {

        if (event.key === "Escape" && posterModal) {
            posterModal.classList.remove("show");
        }
    });


    // =====================================
    // 13. INITIAL LOAD
    // =====================================

    loadCampPosts();

});
