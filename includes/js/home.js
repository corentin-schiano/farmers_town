let selectedItem = "none";
let place = "fields";

init()
document.addEventListener('click', e => {
    if (selectedItem !== "none") {
        selectedItem = "none";
    }

    if (!e.target.closest('.saison-popup') && !e.target.closest('#saison-btn')) {
        closeSaisonPopup();
    }
    if (!e.target.closest('#stock-section')) {
        closeTuto(e);
        closeInterface();
    }
    document.body.style.cursor = "auto";
    e.stopPropagation();
});

function init() {
    addEventFieldSpace();
    addEventFields();
    addEventQuest();
    addEventSilo();
    addEventGrange();
    addEventItem();
}

function addEventQuest() {
    document.querySelector("#quest-button").addEventListener('click', e => {
        openInterface("quetes", e);
        e.stopPropagation();
    });
}

function addEventSilo() {
    document.querySelector("#silo").addEventListener('click', e => {
        openInterfaceStock();
        e.stopPropagation();
    });
}

function addEventGrange() {
    document.querySelector("#grange").addEventListener('click', e => {
        let prodSpot = document.querySelector("#prodSpace");
        document.querySelectorAll(".action").forEach(a => {
            a.classList.toggle("hidden");
        })
        prodSpot.classList.toggle("fields");
        prodSpot.classList.toggle("animals");
        if (prodSpot.classList.contains("fields")) {
            place = "fields";
            fetch("../../includes/actions/actionPlayerFields.php?action=reload")
                .then(res => res.json())
                .then(data => {
                    prodSpot.innerHTML = data.html;
                    addEventFieldSpace();
                    addEventFields();
                    clearTimers();
                })
                .catch(() => {
                    console.log("Erreur dans l'envoi des données");
                });
        } else {
            place = "animals"
            fetch("../../includes/actions/actionPlayerAnimals.php?action=reload")
                .then(res => res.json())
                .then(data => {
                    prodSpot.innerHTML = data.html;
                    addEventAnimals();
                    addAllMotionAnimal();
                })
                .catch(() => {
                    console.log("Erreur dans l'envoi des données");
                });
        }

    });
}

function addEventItem() {
    let items = document.querySelectorAll(".item");
    items.forEach(i => {
        i.addEventListener('click', e => {
            selectedItem = i.id;
            document.body.style.cursor = "url('" + i.src + "'), auto";
            e.stopPropagation();
        });
    });
}

function addEventFields() {
    let fields = document.querySelectorAll(".field");
    fields.forEach(f => {
        addEventToAField(f);
    });
}

function addEventAnimals() {
    let enclos = document.querySelectorAll(".enclo");
    enclos.forEach(e => {
        addEventToAEnclo(e);
    });

    let add = document.querySelector("#addenclo");
    if (add != null) {
        add.addEventListener('click', e => {
            fetch("../includes/actions/actionPlayerAnimals.php?action=add")
                .then(res => res.json())
                .then(data => {
                    document.querySelector("#prodSpace").innerHTML = data.html;

                    let notifSolde = document.querySelector("#prodSpace").querySelector(".notifSolde"); //réaffichage du solde modifié (en négatif uniquement)
                    if (notifSolde && notifSolde.textContent.trim() !== "") {
                        let depence = Number(notifSolde.textContent.trim().substr(1));
                        let oldSolde = document.querySelector("#solde-player").textContent.trim().replaceAll(" ", "");
                        let newSolde = oldSolde - depence;
                        document.querySelector("#solde-player").textContent = reverse(reverse(String(newSolde)).match(/.{1,3}/g).join(" "));
                    }
                    addEventAnimals();
                    addAllMotionAnimal();

                    if (data.levelUp) {
                        updateDisponibleSeed();
                        openInterface('levelUp',e);
                    }
                })
                .catch(() => {
                    console.log("Erreur dans l'envoi des données");
                });
            e.stopPropagation();
        });
    }
}

function addEventToAField(field) {
    field.addEventListener('click', e => {
        if (selectedItem !== "none") {
            let idfield = field.parentNode.dataset.id;
            fetch("../includes/actions/actionField.php?id=" + idfield + "&item=" + selectedItem) //exécute le php
                .then(res => res.json()) //transform le retour en HTML
                .then(data => {
                    document.querySelector("[data-id='" + idfield + "']").innerHTML = data.html; //insert  dans la balise popUp

                    updateSolde(idfield);
                    updateEcoScore(idfield);
                    updateStockCapacityF(idfield);
                    let newfield = document.querySelector("[data-id='" + idfield + "']").querySelector(".field");
                    addEventToAField(newfield);

                    if (data.changeTuto) {
                        openTuto(new Event('click'));
                    }

                    if (data.levelUp) {
                        updateDisponibleSeed();
                        openInterface('levelUp',e);
                    }
                });
        } else {
            let idfield = field.parentNode.dataset.id;
            openUpgradeFieldPopup(idfield, 1);
        }
        e.stopPropagation();
    });
}

function addEventToAEnclo(enclo) {
    enclo.addEventListener('click', e => {
        if (selectedItem !== "none") {
            let idenclo = enclo.parentNode.dataset.id;
            fetch("../includes/actions/actionEnclo.php?id=" + idenclo + "&item=" + selectedItem) //exécute le php
                .then(res => res.json()) //transform le retour en HTML
                .then(data => {
                    document.querySelector("[data-id='" + idenclo + "']").innerHTML = data.html; //insert  dans la balise popUp

                    updateSolde(idenclo);
                    updateEcoScore(idenclo);
                    updateStockCapacityE(idenclo);
                    let newfield = document.querySelector("[data-id='" + idenclo + "']").querySelector(".enclo");
                    addEventToAEnclo(newfield);
                    addMotionAnimals(document.querySelector("[data-id='" + idenclo + "']"));

                    if (data.changeTuto) {
                        openTuto(new Event('click'));
                    }

                    if (data.levelUp) {
                        updateDisponibleSeed();
                        openInterface('levelUp',e);
                    }
                });
        } else {
            let idfield = enclo.parentNode.dataset.id;
            openUpgradeFieldPopup(idfield, 2);
        }
        e.stopPropagation();
    });
}

function addEventFieldSpace() {
    const fieldSpace = document.querySelectorAll(".fieldSpace");
    fieldSpace.forEach(fs => {
        fs.addEventListener('click', e => {
            fetch("../includes/actions/actionPlayerFields.php?action=" + fs.id)
                .then(res => res.json())
                .then(data => {
                    document.querySelector("#prodSpace").innerHTML = data.html;

                    let notifSolde = document.querySelector("#prodSpace").querySelector(".notifSolde"); //réaffichage du solde modifié (en négatif uniquement)
                    if (notifSolde && notifSolde.textContent.trim() !== "") {
                        let depence = Number(notifSolde.textContent.trim().substr(1));
                        let oldSolde = document.querySelector("#solde-player").textContent.trim().replaceAll(" ", "");
                        let newSolde = oldSolde - depence;
                        document.querySelector("#solde-player").textContent = reverse(reverse(String(newSolde)).match(/.{1,3}/g).join(" "));
                    }
                    addEventFields();
                    addEventFieldSpace();

                    if (data.levelUp) {
                        updateDisponibleSeed();
                        openInterface('levelUp',e);
                    }
                });
            e.stopPropagation();
        });
    });
}

function upgradeStock(e) {
    let notifUpgrade = document.querySelector("#btUpSilo");
    fetch("../includes/actions/actionUpStock.php?price=" + notifUpgrade.value)
        .then(res => res.json())
        .then(data => {
            openInterfaceStock();
            notifUpgrade.innerHTML = data.html;
            let notifSolde = notifUpgrade.querySelector(".notifSolde"); //réaffichage du solde modifié (en négatif uniquement)
            if (notifSolde && notifSolde.textContent.trim() !== "") {
                let depence = Number(notifSolde.textContent.trim().substr(1));
                let oldSolde = document.querySelector("#solde-player").textContent.trim().replaceAll(" ", "");
                let newSolde = oldSolde - depence;
                document.querySelector("#solde-player").textContent = reverse(reverse(String(newSolde)).match(/.{1,3}/g).join(" "));

                let stockCapa = document.querySelector("#stockCapacity").textContent.split("/");
                document.querySelector("#stockCapacity").textContent = stockCapa[0] + "/" + (parseInt(stockCapa[1]) + 30);

                if (data.levelUp) {
                    updateDisponibleSeed();
                    openInterface('levelUp',e);
                }
            }
        });
    e.stopPropagation();
}

function updateSolde(idfield) { //Ajouter fonction quete d'une manière ou d'une autre J'AI BESOIN DE LA THUNE QUI RENTRE ET SORS
    let notifSolde = document.querySelector("[data-id='" + idfield + "']").querySelector(".notifSolde"); //réaffichage du solde modifié (en négatif uniquement)
    if (notifSolde && notifSolde.textContent.trim() !== "") {
        let depense = Number(notifSolde.textContent.trim().substring(1));
        let oldSolde = document.querySelector("#solde-player").textContent.trim().replaceAll(" ", "");
        let newSolde = oldSolde - depense;
        document.querySelector("#solde-player").textContent = reverse(reverse(String(newSolde)).match(/.{1,3}/g).join(" "));
    }
}

function updateStockCapacityF(idfield) {
    let notifStock = document.querySelector("[data-id='" + idfield + "']").querySelector(".notifStock"); //réaffichage du solde modifié (en négatif uniquement)
    if (notifStock && notifStock.textContent.trim() !== "") {
        let modif = Number(notifStock.textContent.trim().substring(1));
        if (notifStock.classList.contains("warning")) {
            modif = modif * (-1);
        }

        let stockCapa = document.querySelector("#stockCapacity").textContent.split("/");
        document.querySelector("#stockCapacity").textContent = parseInt(stockCapa[0]) + modif + "/" + stockCapa[1];
    }
}

function updateStockCapacityE(idfield) {
    let notifStock = document.querySelector("[data-id='" + idfield + "']").querySelector(".notifStock"); //réaffichage du solde modifié (en négatif uniquement)
    if (notifStock && notifStock.textContent.trim() !== "") {
        let modif = 0;
        notifStock.querySelectorAll("span").forEach(product => {
            if (notifStock.classList.contains("warning")) {
                modif += -parseInt(product.textContent.trim().substring(1));
            } else {
                modif += parseInt(product.textContent.trim().substring(1));
            }
        })

        let stockCapa = document.querySelector("#stockCapacity").textContent.split("/");
        document.querySelector("#stockCapacity").textContent = parseInt(stockCapa[0]) + modif + "/" + stockCapa[1];
    }
}

// Source - https://stackoverflow.com/a
// Posted by belacqua, modified by community. See post 'Timeline' for change history
// Retrieved 2025-12-09, License - CC BY-SA 4.0
function reverse(s) {
    return s.split("").reverse().join("");
}

function updateEcoScore(idfield) {
    let notifEco = document.querySelector("[data-id='" + idfield + "']").querySelector(".notifEco"); //réaffichage du solde modifié (en négatif uniquement)
    if (notifEco && notifEco.textContent.trim() !== "") {
        let change = parseFloat(notifEco.textContent.trim().substring(1));
        let oldEco = parseFloat(document.querySelector("#ecoScore-player").textContent.trim());
        if (notifEco.classList.contains("warning")) {
            document.querySelector("#ecoScore-player").textContent = oldEco - change + '/10';
        } else if (notifEco.classList.contains("confirm")) {
            document.querySelector("#ecoScore-player").textContent = oldEco + change + '/10';
        }
    }
}

function addAllMotionAnimal() {
    let enclos = document.querySelectorAll(".fieldSlot");
    enclos.forEach(e => {
        addMotionAnimals(e);
    });
}

let currentTimers = new Map();

function addMotionAnimals(newenclo) {
    let animals = newenclo.querySelectorAll(".animal");
    if (animals != null) {
        animals.forEach(a => {
            let timer = setInterval(() => {
                let mouv = Math.round(Math.random() * 2) - 1;
                if (mouv != 0) {
                    a.style.transform = "scaleX(" + mouv + ")";
                }
            }, 500);
            listeTimers = currentTimers.get(newenclo.id);
            if (listeTimers == null) {
                listeTimers = new Array;
            }
            listeTimers.push(timer);
            currentTimers.set(newenclo.id, listeTimers);
        });
    } else {
        currentTimers.get(newenclo.id).forEach(timer => {
            clearInterval(timer);
        });
        currentTimers.set(newenclo.id, []);
    }
}

function clearTimersEnclo(enclo) {
    let timersEnclo = currentTimers.get(enclo.id);
    timersEnclo.forEach(t => {
        clearInterval(t);
    });
}

function clearTimers() {
    currentTimers.forEach(timers => {
        timers.forEach(t => {
            clearInterval(t);
        });
    });
    currentTimers = new Map;
}

//Gestion de la visite
function visite(playerid) {
    closeInterface();
    fetch("../includes/actions/actionVisitePlayer.php?id=" + playerid + "&action=visite")
        .then(res => res.text())
        .then(html => {
            document.querySelector("#playerFarm").innerHTML = html;
            visiteActionFieldSpace();
            visiteActionGrange();
        });
}

function backhome(event) {
    closeInterface();
    fetch("../includes/actions/actionVisitePlayer.php?id=0&action=retour")
        .then(res => res.text())
        .then(html => {
            document.querySelector("#playerFarm").innerHTML = html;
            init();
        });
    event.stopPropagation();
}

function visiteActionFieldSpace() {
    const fieldSpace = document.querySelectorAll(".fieldSpace");
    fieldSpace.forEach(fs => {
        fs.addEventListener('click', e => {
            fetch("../includes/actions/actionPlayerFieldsVisite.php?action=" + fs.id)
                .then(res => res.json())
                .then(data => {
                    document.querySelector("#prodSpace").innerHTML = data.html;
                    visiteActionFieldSpace();
                });
        });
    });
}

function visiteActionGrange() {
    document.querySelector("#grange").addEventListener('click', e => {
        let prodSpot = document.querySelector("#prodSpace");
        document.querySelectorAll(".action").forEach(a => {
            a.classList.toggle("hidden");
        })
        prodSpot.classList.toggle("fields");
        prodSpot.classList.toggle("animals");
        if (prodSpot.classList.contains("fields")) {
            fetch("../../includes/actions/actionPlayerFieldsVisite.php?action=reload")
                .then(res => res.json())
                .then(data => {
                    prodSpot.innerHTML = data.html;
                    visiteActionFieldSpace();
                    clearTimers();
                });
        } else {
            fetch("../../includes/actions/actionPlayerAnimalsVisite.php?action=reload")
                .then(res => res.json())
                .then(data => {
                    prodSpot.innerHTML = data.html;
                    addAllMotionAnimal();
                });
        }

    });
}

//Gestion de certaines interfaces
const interfaceDiv = document.querySelector("#interface");

function openInterfaceStock() {
    document.querySelector("body").style.overflow = "hidden";
    fetch("./interfaces/stock.php")
        .then(res => res.json())
        .then(data => {
            document.querySelector("#stock-div").innerHTML = data.html;

            if (data.changeTuto) {
                openTuto(new Event('click'));
            }
        });
}

function openInterface(nomInterface, event) {
    closeInterface();
    document.querySelector("body").style.overflow = "hidden";
    interfaceDiv.classList.add("open");
    fetch("./interfaces/" + nomInterface + ".php")
        .then(res => res.json())
        .then(data => {
            interfaceDiv.innerHTML = data.html;

            switch (nomInterface) {
                case "classement":
                    reloadRanking();
                    break;
                case "amis":
                    initFriendsListener();
                    break;
                case "ventes":
                    initVentesListener();
                    addChart();
                    break;
                case "messages":
                    clearMessageNotif();
                    initMessagesListener();
                    break;
            }

            interfaceDiv.querySelector(".contenu-interface").addEventListener('click', e => {
                e.stopPropagation();
            });

            if (data.changeTuto) {
                openTuto(new Event('click'));
            }
        });
    event.stopPropagation();
}

function openInterfaceById(nomInterface, id, event) {
    closeInterface();
    document.querySelector("body").style.overflow = "hidden";
    interfaceDiv.classList.add("open");
    fetch("./interfaces/" + nomInterface + ".php?id=" + id)
        .then(res => res.json())
        .then(data => {
            interfaceDiv.innerHTML = data.html;

            switch (nomInterface) {
                case "messages":
                    clearMessageNotif();
                    initMessagesListener();
                    loadMessages(id);
                    break;
            }

            interfaceDiv.querySelector(".contenu-interface").addEventListener('click', e => {
                e.stopPropagation();
            });
        });
    event.stopPropagation();
}

function closeInterface() {
    document.querySelector("#stock-div").innerHTML = "";
    document.querySelector("body").style.overflow = "auto";
    interfaceDiv.innerHTML = "";
    interfaceDiv.classList.remove("open");
    const fieldPopUp = document.querySelectorAll(".upgradePopup");
    const fieldPopupWithSeed = document.querySelectorAll(".upgradePopupWithSeed");
    fieldPopUp.forEach(element => {
        element.innerHTML = "";
    });
    fieldPopupWithSeed.forEach(element => {
        element.innerHTML = "";
    });
}

document.getElementById('saison-btn').addEventListener('click', function (e) {
    openSaisonPopup();
    e.stopPropagation();
});

function openSaisonPopup() {
    document.querySelector("body").style.overflow = "hidden";
    fetch("./interfaces/saison.php")
        .then(res => res.text())
        .then(html => {
            document.querySelector("#saison-popup-container").innerHTML = html;
            startTimerSaison();
        });
}

function closeSaisonPopup() {
    document.querySelector("#saison-popup-container").innerHTML = "";
    document.querySelector("body").style.overflow = "auto";
    stopTimerSaison();
}

function openUpgradeFieldPopup(id, type) {
    fetch("interfaces/upgradeField.php?id=" + id + "&type=" + type + "&t=" + Date.now())
        .then(response => response.text())
        .then(html => {
            document.getElementById("upgradeFieldPopUp" + id).innerHTML = html;
        });
}

function openTuto(event) {
    let tuto = document.querySelector("#tuto");
    document.querySelector("body").style.overflow = "hidden";
    interfaceDiv.classList.add("open");
    fetch("./interfaces/tutoriel.php")
        .then(res => res.json())
        .then(data => {
            tuto.innerHTML = data.html;
        });
    event.stopPropagation();
}

function closeTuto(event) {
    let tuto = document.querySelector("#tuto");
    tuto.innerHTML = "";
    if (interfaceDiv.innerHTML == "") {
        interfaceDiv.classList.remove("open");
    }
    event.stopPropagation();
}

function skip() {
    let tutoDiv = document.querySelector("#tutoDiv");
    fetch("../includes/actions/actionTutoriel.php?action=skip");
    tutoDiv.innerHTML = "";
}

function updateDisponibleSeed(){
    fetch("../includes/actions/actionLevelUp.php?place="+place)
    .then(res => res.json())
    .then(data => {
        document.querySelector("#seeds").innerHTML = data.html;
    }) 
}