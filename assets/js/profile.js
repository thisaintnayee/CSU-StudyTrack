/* ==========================================
   CSU STUDYTRACK
   UNIVERSAL PROFILE DROPDOWN
========================================== */

/* GET PROFILE ELEMENTS */
import('./studytrack-header.js?v=1');

function getProfileElements() {

    const button =
        document.getElementById("profileButton") ||
        document.querySelector(".profile-button");

    const dropdown =
        document.getElementById("profileDropdown");

    return { button, dropdown };

}

/* ==========================================
   OPEN PROFILE DROPDOWN
========================================== */

function openProfile() {

    const { button, dropdown } = getProfileElements();

    if (!button || !dropdown) return;

    dropdown.classList.add("show");

    button.classList.add("active");

    button.setAttribute("aria-expanded", "true");

}

/* ==========================================
   CLOSE PROFILE DROPDOWN
========================================== */

function closeProfile() {

    const { button, dropdown } = getProfileElements();

    if (!button || !dropdown) return;

    dropdown.classList.remove("show");

    button.classList.remove("active");

    button.setAttribute("aria-expanded", "false");

}

/* ==========================================
   TOGGLE PROFILE DROPDOWN
========================================== */

function toggleProfile() {

    const { button, dropdown } = getProfileElements();

    if (!button || !dropdown) return;

    if (dropdown.classList.contains("show")) {

        closeProfile();

    } else {

        openProfile();

    }

}

/* ==========================================
   INITIALIZE PROFILE DROPDOWN
========================================== */

function initializeProfile() {

    const { button, dropdown } = getProfileElements();

    if (!button || !dropdown) return;

    /* PREVENT DUPLICATE EVENT LISTENERS */

    if (button.dataset.profileInitialized === "true") {
        return;
    }

    button.dataset.profileInitialized = "true";

    /* ACCESSIBILITY ATTRIBUTES */

    button.setAttribute("aria-expanded", "false");

    button.setAttribute(
        "aria-controls",
        "profileDropdown"
    );

    closeProfile();

    /* REMOVE OLD INLINE CLICK HANDLER */

    button.removeAttribute("onclick");

    /* PROFILE BUTTON CLICK */

    button.addEventListener("click", function (event) {

        event.preventDefault();

        toggleProfile();

    });

    /* ======================================
       CLOSE WHEN CLICKING OUTSIDE
    ====================================== */

    document.addEventListener("click", function (event) {

        const clickedButton =
            button.contains(event.target);

        const clickedDropdown =
            dropdown.contains(event.target);

        if (!clickedButton && !clickedDropdown) {

            closeProfile();

        }

    });

    /* ======================================
       CLOSE WHEN PRESSING ESCAPE
    ====================================== */

    document.addEventListener("keydown", function (event) {

        if (
            event.key === "Escape" &&
            dropdown.classList.contains("show")
        ) {

            closeProfile();

            button.focus();

        }

    });

    /* ======================================
       CLOSE WHEN SELECTING A MENU LINK
    ====================================== */

    dropdown.querySelectorAll("a")
        .forEach(function (link) {

            link.addEventListener("click", function () {

                closeProfile();

            });

        });

    /* ======================================
       CLOSE WHEN LEAVING THE PROFILE MENU
       USING KEYBOARD NAVIGATION
    ====================================== */

    document.addEventListener("focusin", function (event) {

        if (
            !button.contains(event.target) &&
            !dropdown.contains(event.target)
        ) {

            closeProfile();

        }

    });

    /* ======================================
       RESET WHEN RETURNING TO THE PAGE
    ====================================== */

    window.addEventListener("pageshow", function () {

        closeProfile();

    });

}

/* ==========================================
   RUN AFTER HTML IS LOADED
========================================== */

if (document.readyState === "loading") {

    document.addEventListener(
        "DOMContentLoaded",
        initializeProfile
    );

} else {

    initializeProfile();

}