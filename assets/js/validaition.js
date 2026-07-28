document.addEventListener("DOMContentLoaded", function () {

    const forms = document.querySelectorAll("form");

    forms.forEach(function (form) {

        form.addEventListener("submit", function (e) {

            // First Name
            const firstname = form.querySelector("[name='firstname']");
            if (firstname && firstname.value.trim() === "") {
                alert("Please enter your first name.");
                firstname.focus();
                e.preventDefault();
                return;
            }

            // Last Name
            const lastname = form.querySelector("[name='lastname']");
            if (lastname && lastname.value.trim() === "") {
                alert("Please enter your last name.");
                lastname.focus();
                e.preventDefault();
                return;
            }

            // Full Name
            const fullname = form.querySelector("[name='full_name']");
            if (fullname && fullname.value.trim() === "") {
                alert("Please enter your full name.");
                fullname.focus();
                e.preventDefault();
                return;
            }

            // Email
            const email = form.querySelector("[name='email']");
            if (email) {
                const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

                if (!emailPattern.test(email.value.trim())) {
                    alert("Please enter a valid email address.");
                    email.focus();
                    e.preventDefault();
                    return;
                }
            }

            // Phone
            const phone = form.querySelector("[name='phone']");
            if (phone && phone.value.trim() !== "") {
                const phonePattern = /^[0-9]{10}$/;

                if (!phonePattern.test(phone.value.trim())) {
                    alert("Please enter a valid 10-digit phone number.");
                    phone.focus();
                    e.preventDefault();
                    return;
                }
            }

            // Password
            const password = form.querySelector("[name='password']");
            if (password && password.value.length < 8) {
                alert("Password must be at least 8 characters.");
                password.focus();
                e.preventDefault();
                return;
            }

            // Confirm Password
            const confirm = form.querySelector("[name='confirm_password']");
            if (password && confirm && password.value !== confirm.value) {
                alert("Passwords do not match.");
                confirm.focus();
                e.preventDefault();
                return;
            }

            // Event Title
            const title = form.querySelector("[name='title']");
            if (title && title.value.trim() === "") {
                alert("Please enter the event title.");
                title.focus();
                e.preventDefault();
                return;
            }

            // Description
            const description = form.querySelector("[name='description']");
            if (description && description.value.trim().length < 20) {
                alert("Description must contain at least 20 characters.");
                description.focus();
                e.preventDefault();
                return;
            }

            // Venue
            const venue = form.querySelector("[name='venue']");
            if (venue && venue.value.trim() === "") {
                alert("Please enter the venue.");
                venue.focus();
                e.preventDefault();
                return;
            }

            // Event Date
            const eventDate = form.querySelector("[name='event_date']");
            if (eventDate && eventDate.value === "") {
                alert("Please select an event date.");
                eventDate.focus();
                e.preventDefault();
                return;
            }

            // Event Time
            const eventTime = form.querySelector("[name='event_time']");
            if (eventTime && eventTime.value === "") {
                alert("Please select an event time.");
                eventTime.focus();
                e.preventDefault();
                return;
            }

            // Capacity
            const capacity = form.querySelector("[name='capacity']");
            if (capacity && parseInt(capacity.value) <= 0) {
                alert("Capacity must be greater than 0.");
                capacity.focus();
                e.preventDefault();
                return;
            }

            // Price
            const price = form.querySelector("[name='price']");
            if (price && parseFloat(price.value) < 0) {
                alert("Price cannot be negative.");
                price.focus();
                e.preventDefault();
                return;
            }

            // Contact Message
            const message = form.querySelector("[name='message']");
            if (message && message.value.trim().length < 10) {
                alert("Please enter at least 10 characters.");
                message.focus();
                e.preventDefault();
                return;
            }

        });

    });

});