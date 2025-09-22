
$(document).ready(function () {
    var previousXhr = null;


    $("select").select2();

    if ($.fn.dataTable.isDataTable("#list_players")) {
        $("#list_players").DataTable().clear().destroy();
    }

    var table = $("#list_players").DataTable({
        lengthMenu: [
            [10, 15, 25, 50, 100, 20000000000000],
            [10, 15, 25, 50, 100, "All"],
        ],
        order: [[0, "desc"]],
        ajax: {
            url: Routing.generate("app_admin_parametrage_players_list"),
            type: "get",
            data: function (d) {
                // d.filterDate = filterValue;
            },
            beforeSend: function (jqXHR) {
                if (previousXhr) {
                    previousXhr.abort();
                }
                previousXhr = jqXHR;
            },
        },
        processing: true,
        serverSide: true,
        deferRender: true,
        responsive: true,
        columns: [
            { name: "p.id", data: "id" },
            { name: "p.nom", data: "nom" },
            { name: "p.prenom", data: "prenom" },
            { name: "u.email", data: "email" },
            { name: "p.age", data: "age" },
            { name: "g.designation", data: "genreDesig" },
            { name: "pos.designation", data: "posDesig" },
            { name: "p.valider", data: "valider" },
            { orderable: false, searchable: false, data: "id" },
        ],
        columnDefs: [
            {
                targets: 5,
                render: function (data, type, full, meta) {
                    let color = "";
                    if (data == "Femme") color = "pink";
                    if (data == "Homme") color = "blue";
                    return `<span class="badge bg-${color}  text-white -fg mx-1">${data}</span>`;
                },
            },
            {
                targets: 6,
                render: function (data, type, full, meta) {
                    let color = "";
                    if (data == "Jeueur(se)") color = "cyan";
                    if (data == "Gardien(e)") color = "purple";
                    return `<span class="badge bg-${color}  text-white -fg mx-1">${data}</span>`;
                },
            },
            {
                targets: 7,
                render: function (data, type, full, meta) {
                    if (data == 1) {
                        return `<span class="toggleValide" data-id="${full.id}" style="cursor:pointer;">
                                    <i class="fa-solid fa-circle-check" style="color: #1fbe8e; font-size: 17px !important;"></i>
                                </span>`;
                    } else {
                        return `<span class="toggleValide" data-id="${full.id}" style="cursor:pointer;">
                                    <i class="fa-solid fa-ban" style="color: #e70c53; font-size: 17px !important;"></i>
                                </span>`;
                    }
                }
            },

            {
                targets: 8,
                render: function (data, type, full, meta) {
                    return `<span class="details" data-id="${full.id}" style="cursor:pointer;">
                                    <i class="fa-solid fa-magnifying-glass" style="font-size: 17px !important;"></i>
                                </span>`;
                    // return `
                    //     <div class="dropdown" style="">
                    //         <svg class="icon" fill="black" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    //             <circle cx="12" cy="5" r="2"></circle>
                    //             <circle cx="12" cy="12" r="2"></circle>
                    //             <circle cx="12" cy="19" r="2"></circle>
                    //         </svg>
                    //         <div class="actions dropdown-menu dashboard-dropdown dropdown-menu-center mt-2 py-1">
                    //             <a href="#" data-id="${full.id}" class="dropdown-item toggleEnable">${full.enable == 1 ? "<i class='fa fa-ban'></i>&nbsp; Dévalider" : "<i class='fa fa-circle-check'></i>&nbsp; Valider"}</a>
                    //             <a href="#" data-id="${full.id}" class="dropdown-item privilegeBtn"><i class="fa-solid fa-magnifying-glass"></i>&nbsp; Details</a>
                    //         </div>
                    //     </div>
                    // `;
                },
            },
        ],
        language: datatablesFrench,
        initComplete: function () {
            // Prevent sorting when interacting with select in header
            $("thead .selection").on("click", function (e) {
                e.stopPropagation();
            });
        },
    });

    // toggle valide
    $('body').on('click', '.toggleValide', async function (e) {
        e.preventDefault();
        try {
            let id = $(this).attr('data-id');
            window.notyf.open({
                type: "info",
                message: "En cours..",
                duration: 9000000,
            });
            const request = await axios.post(
                Routing.generate('app_parametrage_players_toggle_valide', { player: id })
            );
            const response = await request.data;
            window.notyf.dismissAll();
            window.notyf.open({
                type: "success",
                message: "Succés",
                duration: 3000,
            });
            table.ajax.reload(false);
        } catch (error) {
            window.notyf.dismissAll();
            console.log(error);
            if (error.response && error.response.data) {
                const message = error.response.data;
                window.notyf.error(message);
            } else {
                window.notyf.error('Something went wrong!');
            }
        }
    })

    // details
    async function getDetails(idPlayer) {
        try {
            const request = await axios.post(
                Routing.generate('app_parametrage_players_details',{
                    idPlayer: idPlayer})
            );
            const response = await request.data;
            $("#playerDetailsModal #detailsBody").html("");
            $("#playerDetailsModal #detailsBody").html(response["detailPlayer"]);
            $("#playerDetailsModal #detailFooter").html("");
            $("#playerDetailsModal #detailFooter").html(response["detailPlayerButtons"]);
            $("select").select2();
        } catch (error) {
            if (error.response && error.response.data) {
                const message = error.response.data.error;
                window.notyf.dismissAll();
                window.notyf.error(message);
            } else {
                window.notyf.dismissAll();
                window.notyf.error("Erreur lors de l'enregistrement");
            }
        }
    }

    $('body').on('click', '.details', async function (e) {
        e.preventDefault();
        articlesArray = [];

        $("#playerDetailsModal #detailsBody").html("");
        $("#playerDetailsModal #detailFooter").html("");
        $("#playerDetailsModal #detailsBody").html(`<div id="spinner-container" style="display: flex;justify-content: center;align-items: center;">
            <div class="page-loader-spinner">
                <div class="custom-spinner" style="margin-right: 100px;"></div>
            </div>
        </div>`);
        $("#playerDetailsModal").modal("show");

        let idPlayer = $(this).attr('data-id')
        await getDetails(idPlayer);
    })
});
