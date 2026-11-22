/*
 * sign-in.js - shared by the patient and staff sign-in pages.
 * The page sets data-area on <body>: "staff" or "patient". The server only checks that kind of account.
 */
(function () {
    const area = document.body.getAttribute("data-area");
    const form = document.getElementById("signInForm");
    const usernameBox = document.getElementById("usernameInput");
    const passwordBox = document.getElementById("passwordInput");
    const errorBox = document.getElementById("signInError");
    const button = document.getElementById("signInButton");
    const toggleButton = document.getElementById("togglePassword");

    toggleButton.addEventListener("click", function () {
        const showing = passwordBox.type === "text";
        passwordBox.type = showing ? "password" : "text";
        toggleButton.textContent = showing ? "Show" : "Hide";
    });

    async function readReply(response) {
        try {
            return await response.json();
        } catch (error) {
            throw new Error("The server did not answer. Check that Apache and MySQL are running in XAMPP.");
        }
    }

    async function signIn() {
        errorBox.textContent = "";
        const username = usernameBox.value.trim();
        const password = passwordBox.value;

        if (username === "" || password === "") {
            errorBox.textContent = "Please enter your username and password.";
            return;
        }

        button.disabled = true;
        button.textContent = "Signing in...";
        try {
            const response = await fetch("api/sign-in.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ username: username, password: password, expectedArea: area })
            });
            const reply = await readReply(response);
            if (!reply.success) {
                throw new Error(reply.message || "Sign-in failed.");
            }
            // Staff go to the PIN page, patients go to their page.
            window.location.href = reply.redirect;
        } catch (error) {
            errorBox.textContent = error.message;
            passwordBox.value = "";
            button.disabled = false;
            button.textContent = "Sign in";
        }
    }

    form.addEventListener("submit", function (event) {
        event.preventDefault();
        signIn();
    });
})();