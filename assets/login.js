$(document).ready(function () {
    // alert("hi");
    $(".tel").each(function () {
        const iti = window.intlTelInput(this, {
        initialCountry: "ma",
        separateDialCode: true,
        utilsScript: "/build/utils.js",
        });

        $(this).data("iti", iti);
    });


    const ponds = [];
    $('input[type="file"]').each(function () {
        const pond = FilePond.create(this, {
            allowImagePreview: false
        });

        // pond.on('addfile', (error, file) => {
        //     if (!error) {
        //         const reader = new FileReader();
        //         reader.onload = function (e) {
        //             document.getElementById('previewDiv').innerHTML = `
        //                 <img src="${e.target.result}" style="max-width: 100%; max-height: 100%;object-fit: contain;" />
        //             `;
        //         }
        //         reader.readAsDataURL(file.file);
        //     }
        // });

        // pond.on('removefile', () => {
        //     document.getElementById('previewDiv').innerHTML = '';
        // });

        ponds.push(pond);
    });

    $('body').on('click', '.register', async function (e) {
        e.preventDefault();
        $('body #registerModal').modal("show")
    })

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

        let formData = new FormData(this);
        ponds.forEach(pond => {
            pond.getFiles().forEach(fileItem => {
                formData.append('files[]', fileItem.file);
            });
        });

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
            const message = error.response.data;
            notyf.dismissAll();
            notyf.error(message);
        }
    });


});
