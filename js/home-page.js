
document.addEventListener("DOMContentLoaded", () => {

    // =====================================
    // 1. INITIALIZE SWIPER
    // =====================================

    const cardWrapper = document.querySelector(".card-wrapper");

    if (cardWrapper && typeof Swiper !== "undefined") {

        new Swiper(".card-wrapper", {
            loop: true,
            spaceBetween: 30,

            // Swiper pagination settings
            pagination: {
                el: ".swiper-pagination",
                clickable: true,
                dynamicBullets: true
            },

            // Swiper navigation settings
            navigation: {
                nextEl: ".swiper-button-next",
                prevEl: ".swiper-button-prev"
            },

            // Responsive slide settings
            breakpoints: {
                0: {
                    slidesPerView: 1
                },
                576: {
                    slidesPerView: 2
                },
                768: {
                    slidesPerView: 3
                },
                1200: {
                    slidesPerView: 4
                }
            }
        });

    }


    // =====================================
    // 2. OPEN BLOOD GROUP POPUPS
    // =====================================

    const modalButtons = document.querySelectorAll(".card-button[data-modal]");

    modalButtons.forEach(button => {

        button.addEventListener("click", () => {

            const modalId = button.getAttribute("data-modal");

            const selectedModal = document.getElementById(modalId);

            if (selectedModal) {

                selectedModal.classList.add("active");

                document.body.style.overflow = "hidden";

            } else {

                console.error("Blood group popup not found:", modalId);

            }

        });

    });


    // =====================================
    // 3. CLOSE BLOOD GROUP POPUPS
    // =====================================

    const bloodModals = document.querySelectorAll(".blood-modal");

    bloodModals.forEach(modal => {

        const closeButton = modal.querySelector(".modal-close");

        const cancelButton = modal.querySelector(".modal-cancel");


        // Close popup function
        function closeModal() {

            modal.classList.remove("active");

            document.body.style.overflow = "";

        }


        // Close popup using close button
        if (closeButton) {

            closeButton.addEventListener("click", closeModal);

        }


        // Close popup using cancel button
        if (cancelButton) {

            cancelButton.addEventListener("click", closeModal);

        }


        // Close popup when clicking outside the content
        modal.addEventListener("click", event => {

            if (event.target === modal) {

                closeModal();

            }

        });

    });


    // =====================================
    // 4. CLOSE POPUP USING ESCAPE KEY
    // =====================================

    document.addEventListener("keydown", event => {

        if (event.key === "Escape") {

            const activeModal = document.querySelector(".blood-modal.active");

            if (activeModal) {

                activeModal.classList.remove("active");

                document.body.style.overflow = "";

            }

        }

    });

});
