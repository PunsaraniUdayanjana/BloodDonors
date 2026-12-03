
document.addEventListener("DOMContentLoaded", () => {

    // =====================================
    // SWIPER INITIALIZATION
    // =====================================

    const cardWrapper = document.querySelector(".card-wrapper");

    if (cardWrapper && typeof Swiper !== "undefined") {

        new Swiper(".card-wrapper", {
            loop: true,
            spaceBetween: 30,

            pagination: {
                el: ".swiper-pagination",
                clickable: true,
                dynamicBullets: true
            },

            navigation: {
                nextEl: ".swiper-button-next",
                prevEl: ".swiper-button-prev"
            },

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
    // OPEN BLOOD GROUP POPUPS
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
    // CLOSE POPUPS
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


        // Close button
        if (closeButton) {

            closeButton.addEventListener("click", closeModal);

        }


        // Cancel button
        if (cancelButton) {

            cancelButton.addEventListener("click", closeModal);

        }


        // Close when clicking outside popup
        modal.addEventListener("click", event => {

            if (event.target === modal) {

                closeModal();

            }

        });

    });


    // =====================================
    // CLOSE POPUP USING ESCAPE KEY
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
