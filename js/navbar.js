
// =========================================
// LOAD COMMON NAVBAR
// =========================================

document.addEventListener("DOMContentLoaded", async () => {

    const navbarContainer = document.getElementById("navbar");

    if (!navbarContainer) return;

    try {

        const response = await fetch("../components/navbar.html");

        if (!response.ok) {
            throw new Error("Failed to load navbar: " + response.status);
        }

        navbarContainer.innerHTML = await response.text();


        // =========================================
        // MOBILE HAMBURGER MENU
        // =========================================

        const menuToggle = document.getElementById("menu-toggle");
        const navLinks = document.getElementById("nav-links");

        if (menuToggle && navLinks) {

            menuToggle.addEventListener("click", () => {

                const isOpen = navLinks.classList.toggle("show");

                menuToggle.setAttribute("aria-expanded", isOpen);

                menuToggle.setAttribute(
                    "aria-label",
                    isOpen ? "Close navigation menu" : "Open navigation menu"
                );

                menuToggle.innerHTML = isOpen
                    ? '<i class="fa-solid fa-xmark"></i>'
                    : '<i class="fa-solid fa-bars"></i>';

            });

        }


        // =========================================
        // DONOR DROPDOWN
        // =========================================

        const donorDropdown = document.querySelector(".dropdown");
        const dropdownToggle = document.querySelector(".dropdown-toggle");

        if (donorDropdown && dropdownToggle) {

            dropdownToggle.addEventListener("click", (event) => {

                event.preventDefault();
                event.stopPropagation();

                donorDropdown.classList.toggle("open");

            });

        }


        // =========================================
        // PROFILE DROPDOWN
        // =========================================

        const profileDropdown = document.querySelector(".profile-dropdown");
        const profileToggle = document.getElementById("profileToggle");

        if (profileDropdown && profileToggle) {

            profileToggle.addEventListener("click", (event) => {

                event.preventDefault();
                event.stopPropagation();

                const isOpen = profileDropdown.classList.toggle("open");

                profileToggle.setAttribute("aria-expanded", isOpen);

            });

        }


        // =========================================
        // LOGOUT
        // =========================================

        const logoutLink = document.getElementById("logoutLink");

        if (logoutLink) {

            logoutLink.addEventListener("click", (event) => {

                event.preventDefault();

                window.location.href = "../php/auth/logout.php";

            });

        }


        // =========================================
        // NOTIFICATION ELEMENTS
        // =========================================

        const notificationButton = document.getElementById("notificationButton");
        const notificationBox = document.getElementById("notificationBox");
        const notificationCount = document.getElementById("notificationCount");
        const notificationList = document.getElementById("notificationList");


        // =========================================
        // EMERGENCY DETAILS MODAL ELEMENTS
        // =========================================

        const emergencyOverlay = document.getElementById("emergencyDetailsOverlay");
        const emergencyContent = document.getElementById("emergencyDetailsContent");

        const closeEmergencyButton = document.getElementById("closeEmergencyDetails");
        const closeEmergencyFooter = document.getElementById("closeEmergencyDetailsFooter");
        const respondButton = document.getElementById("emergencyRespondButton");


        // =========================================
        // ESCAPE HTML
        // =========================================

        function escapeHTML(value) {

            return String(value ?? "").replace(/[&<>"']/g, function (char) {

                const replacements = {
                    "&": "&amp;",
                    "<": "&lt;",
                    ">": "&gt;",
                    '"': "&quot;",
                    "'": "&#039;"
                };

                return replacements[char];

            });

        }


        // =========================================
        // FORMAT NOTIFICATION DATE & TIME
        // =========================================

        function formatNotificationDateTime(dateTime) {

            if (!dateTime) return "Date unavailable";

            // MySQL datetime is stored in Sri Lankan local time.
            // Avoid converting it to UTC.

            const match = String(dateTime).match(
                /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})(?::(\d{2}))?/
            );

            if (!match) return "Date unavailable";

            const [, year, month, day, hour, minute] = match;

            const date = new Date(
                Number(year),
                Number(month) - 1,
                Number(day),
                Number(hour),
                Number(minute)
            );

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
        // CLOSE EMERGENCY DETAILS POPUP
        // =========================================

        function closeEmergencyDetails() {

            if (emergencyOverlay) {
                emergencyOverlay.classList.remove("show");
            }

        }


        if (closeEmergencyButton) {
            closeEmergencyButton.addEventListener("click", closeEmergencyDetails);
        }

        if (closeEmergencyFooter) {
            closeEmergencyFooter.addEventListener("click", closeEmergencyDetails);
        }


        // Close when clicking outside modal

        if (emergencyOverlay) {

            emergencyOverlay.addEventListener("click", (event) => {

                if (event.target === emergencyOverlay) {
                    closeEmergencyDetails();
                }

            });

        }


        // Close with Escape key

        document.addEventListener("keydown", (event) => {

            if (event.key === "Escape") {
                closeEmergencyDetails();
            }

        });


        // =========================================
        // DISPLAY EMERGENCY REQUEST DETAILS
        // =========================================

        function displayEmergencyDetails(request) {

            if (!emergencyContent) return;

            const requester = escapeHTML(request.requester_name);
            const age = escapeHTML(request.age);
            const bloodGroup = escapeHTML(request.blood_group);
            const location = escapeHTML(request.location);
            const hospital = escapeHTML(request.hospital);
            const contact = escapeHTML(request.contact_number);

            const additionalDetails = escapeHTML(
                request.additional_details || "No additional details provided."
            );

            let requestDate = "Not available";

            if (request.created_at) {

                const date = new Date(
                    String(request.created_at).replace(" ", "T")
                );

                if (!isNaN(date.getTime())) {
                    requestDate = date.toLocaleString();
                }

            }

            emergencyContent.innerHTML = `

                <div class="emergency-request-info">

                    <div class="emergency-request-blood">

                        <span class="emergency-blood-label">
                            Required Blood Group
                        </span>

                        <strong>${bloodGroup}</strong>

                    </div>


                    <div class="emergency-request-details">

                        <div class="emergency-detail-row">
                            <i class="fa-solid fa-user"></i>
                            <div>
                                <span>Requester Name</span>
                                <strong>${requester}</strong>
                            </div>
                        </div>


                        <div class="emergency-detail-row">
                            <i class="fa-solid fa-calendar"></i>
                            <div>
                                <span>Age</span>
                                <strong>${age} years</strong>
                            </div>
                        </div>


                        <div class="emergency-detail-row">
                            <i class="fa-solid fa-location-dot"></i>
                            <div>
                                <span>Location</span>
                                <strong>${location}</strong>
                            </div>
                        </div>


                        <div class="emergency-detail-row">
                            <i class="fa-solid fa-hospital"></i>
                            <div>
                                <span>Hospital</span>
                                <strong>${hospital}</strong>
                            </div>
                        </div>


                        <div class="emergency-detail-row">
                            <i class="fa-solid fa-phone"></i>
                            <div>
                                <span>Contact Number</span>
                                <strong>${contact}</strong>
                            </div>
                        </div>


                        <div class="emergency-detail-row">
                            <i class="fa-solid fa-clock"></i>
                            <div>
                                <span>Request Date</span>
                                <strong>${escapeHTML(requestDate)}</strong>
                            </div>
                        </div>

                    </div>


                    <div class="emergency-additional-details">

                        <h3>
                            <i class="fa-solid fa-circle-info"></i>
                            Additional Details
                        </h3>

                        <p>${additionalDetails}</p>

                    </div>

                </div>

            `;

        }


        // =========================================
        // OPEN EMERGENCY REQUEST DETAILS POPUP
        // =========================================

        async function openEmergencyDetails(requestId) {

            if (!emergencyOverlay || !emergencyContent) {
                console.error("Emergency details modal not found.");
                return;
            }

            // Close notification dropdown

            notificationBox?.classList.remove("show");
            notificationButton?.setAttribute("aria-expanded", "false");


            // Show popup

            emergencyOverlay.classList.add("show");

            emergencyContent.innerHTML = `

                <div class="emergency-details-loading">

                    <i class="fa-solid fa-spinner fa-spin"></i>

                    <p>Loading request details...</p>

                </div>

            `;


            try {

                const response = await fetch(
                    "../php/emergency/get_request_details.php?request_id=" +
                    encodeURIComponent(requestId),
                    {
                        method: "GET",
                        credentials: "same-origin"
                    }
                );

                if (!response.ok) {
                    throw new Error("Failed to load request details.");
                }

                const data = await response.json();

                if (!data.success) {
                    throw new Error(
                        data.message || "Unable to load request details."
                    );
                }

                const request =
                    data.request ||
                    data.request_details ||
                    data.details ||
                    data;

                displayEmergencyDetails(request);

                // Store request ID

                if (respondButton) {
                    respondButton.dataset.requestId = requestId;
                }


            } catch (error) {

                console.error("Emergency details error:", error);

                emergencyContent.innerHTML = `

                    <div class="emergency-details-loading">

                        <i class="fa-solid fa-circle-exclamation"></i>

                        <p>
                            ${escapeHTML(error.message)}
                        </p>

                    </div>

                `;

            }

        }


        // =========================================
        // RESPOND TO EMERGENCY REQUEST
        // =========================================

        if (respondButton) {

            respondButton.addEventListener("click", async () => {

                const requestId = respondButton.dataset.requestId;

                if (!requestId) {
                    alert("Emergency request not found.");
                    return;
                }

                const originalButtonHTML = respondButton.innerHTML;

                respondButton.disabled = true;

                respondButton.innerHTML = `
                    <i class="fa-solid fa-spinner fa-spin"></i>
                    Responding...
                `;

                try {

                    const formData = new FormData();

                    formData.append("request_id", requestId);

                    const response = await fetch(
                        "../php/emergency/respond_to_request.php",
                        {
                            method: "POST",
                            body: formData,
                            credentials: "same-origin"
                        }
                    );

                    if (!response.ok) {
                        throw new Error("Response request failed.");
                    }

                    const data = await response.json();

                    if (!data.success) {
                        alert(data.message || "Unable to respond to request.");
                        return;
                    }

                    alert(data.message);

                    // Change button after successful response

                    respondButton.innerHTML = `
                        <i class="fa-solid fa-check"></i>
                        Response Submitted
                    `;

                    respondButton.disabled = true;

                } catch (error) {

                    console.error("Emergency response error:", error);

                    alert("Something went wrong. Please try again.");

                } finally {

                    if (!respondButton.innerHTML.includes("Response Submitted")) {

                        respondButton.disabled = false;
                        respondButton.innerHTML = originalButtonHTML;

                    }

                }

            });

        }


        // =========================================
        // MARK EMERGENCY NOTIFICATION AS READ
        // =========================================

        async function markNotificationAsRead(notificationId) {

            try {

                const formData = new FormData();

                formData.append("notification_id", notificationId);

                const response = await fetch(
                    "../php/emergency/mark_notification_read.php",
                    {
                        method: "POST",
                        body: formData,
                        credentials: "same-origin"
                    }
                );

                if (!response.ok) {
                    throw new Error("Failed to update notification.");
                }

                const data = await response.json();

                if (!data.success) {
                    throw new Error(
                        data.message || "Notification update failed."
                    );
                }

                await loadNotifications();

                return true;

            } catch (error) {

                console.error("Mark notification as read error:", error);

                return false;

            }

        }


        // =========================================
        // MARK CAMP NOTIFICATION AS READ
        // =========================================

        async function markCampNotificationAsRead(notificationId) {

            try {

                const formData = new FormData();

                formData.append("notification_id", notificationId);

                const response = await fetch(
                    "../php/donation-camps/mark_camp_notification_read.php",
                    {
                        method: "POST",
                        body: formData,
                        credentials: "same-origin"
                    }
                );

                if (!response.ok) {
                    throw new Error("Failed to update camp notification.");
                }

                const data = await response.json();

                if (!data.success) {
                    throw new Error(
                        data.message || "Camp notification update failed."
                    );
                }

                await loadNotifications();

                return true;

            } catch (error) {

                console.error("Mark camp notification as read error:", error);

                return false;

            }

        }


        // =========================================
        // MARK DONOR UPDATE NOTIFICATION AS READ
        // =========================================

        async function markDonorUpdateNotificationAsRead(notificationId) {

            try {

                const formData = new FormData();

                formData.append("notification_id", notificationId);

                const response = await fetch(
                    "../php/donors/mark_donor_update_notification_read.php",
                    {
                        method: "POST",
                        body: formData,
                        credentials: "same-origin"
                    }
                );

                if (!response.ok) {
                    throw new Error("Failed to update donor reminder.");
                }

                const data = await response.json();

                if (!data.success) {
                    throw new Error(
                        data.message || "Donor reminder update failed."
                    );
                }

                await loadNotifications();

                return true;

            } catch (error) {

                console.error("Mark donor reminder as read error:", error);

                return false;

            }

        }


        // =========================================
        // LOAD NOTIFICATIONS
        // =========================================

        async function loadNotifications() {

            if (!notificationCount || !notificationList) return;

            try {

                const response = await fetch(
                    "../php/emergency/get_notifications.php",
                    {
                        method: "GET",
                        credentials: "same-origin"
                    }
                );

                if (!response.ok) {
                    throw new Error("Notification request failed.");
                }

                const data = await response.json();

                if (!data.success) {
                    throw new Error(
                        data.message || "Failed to load notifications."
                    );
                }


                // =========================================
                // UPDATE UNREAD COUNT
                // =========================================

                const unread = Number(data.unread_count) || 0;

                notificationCount.textContent =
                    unread > 99 ? "99+" : unread;

                notificationCount.style.display =
                    unread > 0 ? "inline-flex" : "none";


                // =========================================
                // EMPTY STATE
                // =========================================

                if (!data.notifications || data.notifications.length === 0) {

                    notificationList.innerHTML = `
                        <p class="no-notifications">
                            No notifications yet.
                        </p>
                    `;

                    return;

                }


                // =========================================
                // RENDER NOTIFICATIONS
                // =========================================

                notificationList.innerHTML = data.notifications.map(notification => {

                    const notificationId = Number(notification.notification_id);
                    const requestId = Number(notification.request_id);
                    const campId = Number(notification.camp_id);

                    const notificationType =
                        notification.notification_type || "emergency";

                    const isUnread = Number(notification.is_read) === 0;

                    const notificationDateTime = escapeHTML(
                        formatNotificationDateTime(notification.created_at)
                    );

                    let notificationContent = "";


                    // =========================================
                    // CAMP NOTIFICATION
                    // =========================================

                    if (notificationType === "camp") {

                        const campName = escapeHTML(notification.camp_name);

                        notificationContent = `

                            <div class="notification-item-icon">
                                <i class="fa-solid fa-calendar-days"></i>
                            </div>

                            <div class="notification-item-content">

                                <p class="notification-message">
                                    <strong>New Blood Donation Camp!</strong>
                                </p>

                                <p class="notification-location">
                                    A new blood donation camp has been announced.
                                    Check the details and join!
                                </p>

                                <p class="notification-hospital">
                                    <i class="fa-solid fa-calendar-check"></i>
                                    ${campName}
                                </p>

                                <p class="notification-date">
                                    <i class="fa-regular fa-clock"></i>
                                    ${notificationDateTime}
                                </p>

                                ${isUnread
                                    ? '<span class="notification-unread-label">New</span>'
                                    : ''
                                }

                            </div>

                        `;

                    }


                    // =========================================
                    // DONOR UPDATE REMINDER NOTIFICATION
                    // =========================================

                    else if (notificationType === "donor_update") {

                        notificationContent = `

                            <div class="notification-item-icon">
                                <i class="fa-solid fa-user-pen"></i>
                            </div>

                            <div class="notification-item-content">

                                <p class="notification-message">
                                    <strong>Update Your Donor Details!</strong>
                                </p>

                                <p class="notification-location">
                                    It is time to update your donor details.
                                    Please review your weight, location,
                                    health conditions and other information.
                                </p>

                                <p class="notification-date">
                                    <i class="fa-regular fa-clock"></i>
                                    ${notificationDateTime}
                                </p>

                                ${isUnread
                                    ? '<span class="notification-unread-label">New</span>'
                                    : ''
                                }

                            </div>

                        `;

                    }


                    // =========================================
                    // RESPONSE NOTIFICATION
                    // =========================================

                    else if (notificationType === "response") {

                        notificationContent = `

                            <div class="notification-item-icon">
                                <i class="fa-solid fa-check-circle"></i>
                            </div>

                            <div class="notification-item-content">

                                <p class="notification-message">
                                    Someone has responded to your emergency request.
                                </p>

                                <p class="notification-location">
                                    <i class="fa-solid fa-users"></i>
                                    Go to Available Donors page to view the responded donors.
                                </p>

                                <p class="notification-date">
                                    <i class="fa-regular fa-clock"></i>
                                    ${notificationDateTime}
                                </p>

                                ${isUnread
                                    ? '<span class="notification-unread-label">New</span>'
                                    : ''
                                }

                            </div>

                        `;

                    }


                    // =========================================
                    // EMERGENCY REQUEST NOTIFICATION
                    // =========================================

                    else {

                        const requester = escapeHTML(notification.requester_name);
                        const bloodGroup = escapeHTML(notification.blood_group);
                        const location = escapeHTML(notification.location);
                        const hospital = escapeHTML(notification.hospital);

                        notificationContent = `

                            <div class="notification-item-icon">
                                <i class="fa-solid fa-droplet"></i>
                            </div>

                            <div class="notification-item-content">

                                <p class="notification-message">
                                    <strong>${requester}</strong>
                                    needs blood (${bloodGroup}).
                                </p>

                                <p class="notification-location">
                                    <i class="fa-solid fa-location-dot"></i>
                                    ${location}
                                </p>

                                <p class="notification-hospital">
                                    <i class="fa-solid fa-hospital"></i>
                                    ${hospital}
                                </p>

                                <p class="notification-date">
                                    <i class="fa-regular fa-clock"></i>
                                    ${notificationDateTime}
                                </p>

                                ${isUnread
                                    ? '<span class="notification-unread-label">New</span>'
                                    : ''
                                }

                            </div>

                        `;

                    }


                    return `

                        <div class="emergency-notification-item
                            ${isUnread ? "unread" : "read"}"

                            data-notification-id="${notificationId}"
                            data-request-id="${requestId}"
                            data-notification-type="${escapeHTML(notificationType)}"
                            data-camp-id="${campId || 0}"

                            style="cursor:pointer;">

                            ${notificationContent}

                        </div>

                    `;

                }).join("");


                // =========================================
                // CLICK NOTIFICATION
                // =========================================

                const notificationItems = notificationList.querySelectorAll(
                    ".emergency-notification-item"
                );

                notificationItems.forEach(item => {

                    item.addEventListener("click", async () => {

                        const notificationId = item.dataset.notificationId;
                        const requestId = item.dataset.requestId;
                        const notificationType = item.dataset.notificationType;
                        const campId = Number(item.dataset.campId || 0);


                        // =========================================
                        // CAMP NOTIFICATION
                        // =========================================

                        if (notificationType === "camp") {

                            if (campId <= 0) {
                                console.error("Invalid camp ID.");
                                return;
                            }

                            // Mark as read if unread

                            if (item.classList.contains("unread")) {

                                await markCampNotificationAsRead(notificationId);

                            }

                            // Close notification dropdown

                            notificationBox?.classList.remove("show");

                            notificationButton?.setAttribute(
                                "aria-expanded",
                                "false"
                            );

                            // Navigate to relevant Camp post

                            window.location.href =
                                "../html/donation-camps.html#camp-post-" + campId;

                            return;

                        }


                        // =========================================
                        // DONOR UPDATE REMINDER NOTIFICATION
                        // =========================================

                        if (notificationType === "donor_update") {

                            // Mark as read if unread

                            if (item.classList.contains("unread")) {

                                const success = await markDonorUpdateNotificationAsRead(
                                    notificationId
                                );

                                if (!success) {
                                    console.error(
                                        "Unable to mark donor reminder as read."
                                    );
                                }

                            }

                            // Close notification dropdown

                            notificationBox?.classList.remove("show");

                            notificationButton?.setAttribute(
                                "aria-expanded",
                                "false"
                            );

                            // Navigate to Registered Donors page

                            window.location.href =
                                "../html/registered-donors.html";

                            return;

                        }


                        // =========================================
                        // VALIDATE EMERGENCY REQUEST ID
                        // =========================================

                        if (!requestId || Number(requestId) <= 0) {

                            console.error("Invalid emergency request ID.");

                            return;

                        }


                        // Mark Emergency notification as read

                        if (item.classList.contains("unread")) {

                            await markNotificationAsRead(notificationId);

                        }


                        // Close notification dropdown

                        notificationBox?.classList.remove("show");

                        notificationButton?.setAttribute(
                            "aria-expanded",
                            "false"
                        );


                        // =========================================
                        // RESPONSE NOTIFICATION
                        // =========================================

                        if (notificationType === "response") {

                            window.location.href = "../html/available-donors.html";

                            return;

                        }


                        // =========================================
                        // EMERGENCY REQUEST NOTIFICATION
                        // =========================================

                        await openEmergencyDetails(requestId);

                    });

                });


            } catch (error) {

                console.error("Notification loading error:", error);

            }

        }


        // =========================================
        // NOTIFICATION DROPDOWN
        // =========================================

        if (notificationButton && notificationBox) {

            notificationButton.addEventListener("click", (event) => {

                event.preventDefault();
                event.stopPropagation();

                const isOpen = notificationBox.classList.toggle("show");

                notificationButton.setAttribute("aria-expanded", isOpen);

                if (isOpen) {
                    loadNotifications();
                }

            });

        }


        // =========================================
        // AUTO UPDATE NOTIFICATIONS
        // =========================================

        loadNotifications();

        setInterval(loadNotifications, 5000);


        // =========================================
        // CLOSE DROPDOWNS WHEN CLICKING OUTSIDE
        // =========================================

        document.addEventListener("click", (event) => {

            // Donor Dropdown

            if (
                donorDropdown &&
                !donorDropdown.contains(event.target)
            ) {

                donorDropdown.classList.remove("open");

            }


            // Profile Dropdown

            if (
                profileDropdown &&
                !profileDropdown.contains(event.target)
            ) {

                profileDropdown.classList.remove("open");

                profileToggle?.setAttribute("aria-expanded", "false");

            }


            // Notification Dropdown

            if (
                notificationButton &&
                notificationBox &&
                !notificationButton.contains(event.target) &&
                !notificationBox.contains(event.target)
            ) {

                notificationBox.classList.remove("show");

                notificationButton.setAttribute("aria-expanded", "false");

            }

        });


    } catch (error) {

        console.error("Navbar loading error:", error);

    }

});
