// ===============================
// EventSphere Main JavaScript
// ===============================


// ===============================
// Mobile Navigation
// ===============================

const menuToggle = document.getElementById("menuToggle");
const navLinks = document.getElementById("navLinks");

if (menuToggle && navLinks) {

    menuToggle.addEventListener("click", () => {

        navLinks.classList.toggle("show");

        const isOpen = navLinks.classList.contains("show");

        menuToggle.setAttribute("aria-expanded", isOpen);

    });


    // Close mobile menu after clicking a link
    navLinks.querySelectorAll("a").forEach((link) => {

        link.addEventListener("click", () => {

            navLinks.classList.remove("show");

            menuToggle.setAttribute("aria-expanded", "false");

        });

    });

}


// ===============================
// Header Shadow on Scroll
// ===============================

const header = document.querySelector(".header");

if (header) {

    window.addEventListener("scroll", () => {

        if (window.scrollY > 20) {

            header.style.boxShadow =
                "0 8px 25px rgba(0,0,0,.08)";

        } else {

            header.style.boxShadow =
                "0 2px 10px rgba(0,0,0,.05)";

        }

    });

}


// ===============================
// Smooth Anchor Scrolling
// ===============================

document.querySelectorAll('a[href^="#"]').forEach((anchor) => {

    anchor.addEventListener("click", function (e) {

        const targetId = this.getAttribute("href");

        // Ignore empty "#"
        if (!targetId || targetId === "#") {
            return;
        }

        const target = document.querySelector(targetId);

        if (target) {

            e.preventDefault();

            target.scrollIntoView({
                behavior: "smooth",
                block: "start"
            });

        }

    });

});


// ===============================
// Scroll To Top Button
// ===============================

let topBtn = document.getElementById("topBtn");

// Create button if it doesn't already exist
if (!topBtn) {

    topBtn = document.createElement("button");

    topBtn.id = "topBtn";

    topBtn.innerHTML = "↑";

    topBtn.setAttribute("aria-label", "Scroll to top");

    document.body.appendChild(topBtn);

}


// Show / Hide button
window.addEventListener("scroll", () => {

    topBtn.classList.toggle(
        "show",
        window.scrollY > 300
    );

});


// Scroll to top
topBtn.addEventListener("click", () => {

    window.scrollTo({
        top: 0,
        behavior: "smooth"
    });

});


// ===============================
// Profile Image Preview
// ===============================

const profileImage =
    document.getElementById("profileImage");

if (profileImage) {

    profileImage.addEventListener("change", function () {

        if (this.files && this.files.length > 0) {

            const previewImage =
                document.getElementById("previewImage");

            if (previewImage) {

                previewImage.src =
                    URL.createObjectURL(this.files[0]);

            }

        }

    });

}


// ===============================
// Fade Animation
// ===============================

const animatedElements = document.querySelectorAll(
    ".event-card," +
    ".feature-card," +
    ".food-card," +
    ".step-card," +
    ".testimonial," +
    ".stat-card"
);


if ("IntersectionObserver" in window) {

    const observer = new IntersectionObserver(
        (entries, observer) => {

            entries.forEach((entry) => {

                if (entry.isIntersecting) {

                    entry.target.classList.add("fade-up");

                    observer.unobserve(entry.target);

                }

            });

        },
        {
            threshold: 0.15
        }
    );


    animatedElements.forEach((element) => {

        observer.observe(element);

    });

} else {

    // Fallback for older browsers
    animatedElements.forEach((element) => {

        element.classList.add("fade-up");

    });

}