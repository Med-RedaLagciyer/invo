$("#register").on("submit", async function (e) {
    e.preventDefault();

    // email validation
    const email = $("#email").val().trim();
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        notyf.error("Veuillez entrer une adresse e-mail valide.");
        $("#email").focus();
        return;
    }

    // number validation
    const number = $("#tel").val().trim();
    const numberRegex = /^\+212\s?[5-7]\d{8}$/;
    if (!numberRegex.test(number)) {
        notyf.error("Veuillez entrer un numéro valide au format +212 600000000");
        $("#tel").focus();
        return;
    }


    let formData = new FormData(this);
    notyf.open({
        type: "info",
        message: "En cours...",
        duration: 90000,
    });
    try {
        const request = await axios.post(
        Routing.generate("app_register_new"),
        formData
        );
        const response = request.data;
        await notyf.dismissAll();
        console.log(response);
        notyf.open({
        type: "info",
        message: response,
        });
        window.location = Routing.generate("app_login");
    } catch (error) {
        console.log(error);
        const message = error.response.data;
        notyf.dismissAll();
        notyf.error(message);
    }
});
