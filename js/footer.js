
// =========================================
// 1. LOAD COMMON FOOTER COMPONENT
// =========================================

fetch("../components/footer.html")

    // Check response and read footer HTML
    .then(response => {

        if (!response.ok) {
            throw new Error("Footer file not found");
        }

        return response.text();

    })

    // Insert footer HTML into the page
    .then(data => {

        document.getElementById("footer").innerHTML = data;

    })

    // Handle footer loading errors
    .catch(error => console.error("Footer Error:", error));
