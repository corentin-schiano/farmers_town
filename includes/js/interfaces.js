// --- --- -- JS de l'interface compte --- --- --- //

function openPopUp(type, event) {
    fetch("../includes/actions/actionPopUp.php?typePopUp=" + type)
        .then(res => res.text())
        .then(html => {
            document.getElementById("PopUp").innerHTML = html;
        })
        .catch(() => {
            console.log("Erreur dans l'envoi des données");
        });
    document.querySelector("#PopUp").addEventListener('click', e => {
        e.stopPropagation();
    });

    document.getElementById("overlay").classList.add("active");
    document.getElementById("overlay").addEventListener('click', e => {
        closePopUpCompte(e);
    });

    event.stopPropagation();
}

function closePopUpCompte(event) {
    document.getElementById("PopUp").innerHTML = "";
    document.getElementById("overlay").classList.remove("active");
    event.stopPropagation();
}

function changePseudo(event) {
    let newPseudo = document.querySelector("#new-pseudo").value;
    document.querySelector("#errorPseudo").textContent = "";

    if (newPseudo === "") {
        document.querySelector("#errorPseudo").textContent = "Veuillez entrer un pseudo";
    } else {
        fetch("../includes/actions/actionInfos.php?pseudo=" + newPseudo)
            .then(res => res.json())
            .then(data => {
                if (data.html === "") {
                    document.querySelector("#errorPseudo").textContent = "Le nouveau pseudo doit être unique";
                } else {
                    closePopUpCompte(event);
                    document.querySelector("#pseudoPlayer").textContent = newPseudo;
                    document.querySelector("#confirmChange").textContent = data.html;
                    document.querySelector("#pseudo-player").textContent = newPseudo;
                }

                setTimeout(() => {
                    document.querySelector("#confirmChange").textContent = "";
                }, 5000);
            })
            .catch(() => {
                console.log("Erreur dans l'envoi des données");
            });
    }
    event.stopPropagation();
}

function changeEmail(event) {
    let newEmail = document.querySelector("#new-email").value;
    document.querySelector("#errorEmail").textContent = "";

    if (newEmail === "" || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(newEmail)) {
        document.querySelector("#errorEmail").textContent = "Veuillez entrer un email valide";
    } else {
        fetch("../includes/actions/actionInfos.php?email=" + newEmail)
            .then(res => res.json())
            .then(data => {
                if (data.html === "") {
                    document.querySelector("#errorEmail").textContent = "L'email doit être unique";
                } else {
                    closePopUpCompte(event);
                    document.querySelector("#emailPlayer").textContent = newEmail;
                    document.querySelector("#confirmChange").textContent = data.html;
                }

                setTimeout(() => {
                    document.querySelector("#confirmChange").textContent = "";
                }, 5000);
            })
            .catch(() => {
                console.log("Erreur dans l'envoi des données");
            });
    }
    event.stopPropagation();
}

function changePassword(event) {
    let pw = document.querySelector("#actual-password").value;
    let newpw = document.querySelector("#new-password").value;
    let confpw = document.querySelector("#confirm-password").value;
    document.querySelector("#errorMdp").textContent = "";
    document.querySelector("#errorNmdp").textContent = "";
    document.querySelector("#errorConfMdp").textContent = "";

    if (pw === "") {
        document.querySelector("#errorMdp").textContent = "Veuillez entrer votre mot de passe";
    } else if (newpw === "") {
        document.querySelector("#errorNmdp").textContent = "Veuillez entrer un nouveau mot de passe";
    } else if (confpw === "") {
        document.querySelector("#errorConfMdp").textContent = "Veuillez confirmer votre mot de passe";
    } else if (newpw !== confpw) {
        document.querySelector("#errorConfMdp").textContent = "Les mots de passe ne sont pas identiques";
    } else if (newpw.length < 6) {
        document.querySelector("#errorNmdp").textContent = "Le mot de passe doit contenir au moins 6 caractères";
    } else {
        fetch("../includes/actions/actionInfos.php?password=" + pw + "&newpassword=" + newpw)
            .then(res => res.json())
            .then(data => {
                if (data.html === "1") {
                    document.querySelector("#confirmChange").textContent = "Changement effectué";
                    closePopUpCompte(event);
                } else if (statusbar.html === "2") {
                    document.querySelector("#errorNmdp").textContent = "Ceci est votre mot de passe";
                } else if (data.html === "0") {
                    document.querySelector("#errorMdp").textContent = "Mot de passe incorrect";
                }

                setTimeout(() => {
                    document.querySelector("#confirmChange").textContent = "";
                }, 5000);
            });
        event.stopPropagation();
    }
}

//ajout du js pour voir less mots de passe car c'est cool : à faire 


// --- --- --- JS de l'interface classement --- --- --- //

function reloadRanking() {
    let search = document.getElementById("searchbar").value; //recupère le contenu de searchbar
    if (search === '') {
        search = '';
    }

    fetch("../includes/actions/actionRanking.php?search=" + search)    //execute la page concernée par le lien
        .then(res => res.text())
        .then(html => {
            document.getElementById("ranking").innerHTML = html;    // ajoute le contenu de l'exécution dans la div ranking
            initPlayerListener();
        });
}

function reset() {
    document.getElementById("searchbar").value = '';
    reloadRanking();
}

function initPlayerListener() {
    document.querySelectorAll(".player").forEach(p => {
        p.addEventListener('click', (e) => { //distribue les evenements de clic sur la page
            let id = p.dataset.id;
            if (!popUpOn) {     //s'il n'y a pas de popUp ouverte
                openPopUpPlayer(id, e);
            } else {
                closePopUp();
            }
        });
    });

    document.querySelector("#ranking-section").addEventListener('click', e => {
        if (popUpOn) {
            closePopUp();
        }
    });
}

function interactPlayer(id, action, event) {
    fetch("../includes/actions/actionPlayers.php?id=" + id + "&action=" + action)
        .then(res => res.json())
        .then(data => {
            if (action == 'supprFriend' && document.querySelector("#ami-section") == null) {
                closeInterface();
                openInterface('amis', event);
            }

            if (document.querySelector("#ami-section") != null) {
                if (action == 'supprFriend') {
                    document.querySelector("#friends").innerHTML = data.html;
                    document.querySelector("#confirm").textContent = "Ami retiré";
                } else if (action == 'addFriend') {
                    document.querySelector('#demandes').innerHTML = data.html;
                    document.querySelector('[data-id="' + id + '"]').innerHTML = "";
                    initFriendsListener();
                    document.querySelector("#confirm").textContent = "Demande envoyée";
                } else {
                    document.querySelector("#confirm").textContent = data.html;
                }
                setTimeout(() => {
                    document.querySelector("#confirm").innerHTML = "";
                }, 2000);
            }
        });
    closePopUp();
    event.stopPropagation();
}

function openPopUpPlayer(id, e) {
    fetch("../includes/actions/actionPopUp.php?id=" + id + "&typePopUp=joueur") //exécute le php
        .then(res => res.text()) //transform le retour en HTML
        .then(html => {
            document.getElementById("popUp").innerHTML = html; //insert  dans la balise popUp
            let popUp = document.getElementById("popUp");
            document.querySelector(".container").style.overflow = "hidden";
            popUp.style.display = "block";
            popUp.style.left = e.clientX + "px";
            popUp.style.top = e.clientY + "px";
            popUpOn = true;
        });
    e.stopPropagation();
}

function closePopUp() {
    document.getElementById("popUp").style.display = "none";
    document.querySelector(".container").style.overflow = "auto";
    popUpOn = false;
}

let popUpOn = false;


// --- --- --- JS de l'interface amis --- --- --- //

function initFriendsListener() {
    const friends = document.querySelectorAll('.friend');
    friends.forEach(f => {
        f.addEventListener('click', (e) => {
            let id = f.dataset.id;
            if (!popUpOn) { //s'il n'y a pas de popUp ouverte
                openPopUpPlayer(id, e);
            } else {
                closePopUp();
            }
        });
    });

    document.querySelector("#ami-section").addEventListener('clic', e => {
        if (popUpOn) {
            closePopUp();
        }
    });
}

function changeMode(event){
    const sectionFriend = document.querySelector("#ami-section");
    const buttonChange = document.querySelector("button.change");
    sectionFriend.classList.toggle("friendMode");
    sectionFriend.classList.toggle("searchMode");

    if (sectionFriend.classList.contains("friendMode")) {
        buttonChange.textContent = "Ajouter un ami";
    } else {
        buttonChange.textContent = "Retour aux amis"
    }
    event.stopPropagation();
}

function acceptFriend(friendid) {
    fetch("../includes/actions/actionPlayers.php?id=" + friendid + "&action=confirmFriend")
        .then(res => res.json())
        .then(data => {
            document.querySelector("#friends").innerHTML = data.html;
            initFriendsListener();
            document.querySelector("#d" + friendid + " .actions").innerHTML = "Demande acceptée";
            setTimeout(() => {
                document.querySelector("#d" + friendid).innerHTML = "";
                document.querySelector("#d" + friendid).classList.remove("demande");
            }, 2000);

            if (data.clear) {
                setTimeout(() => {
                    document.querySelector("#demandes").innerHTML = "";
                }, 2000)
            }
        });
}

function denyFriend(friendid) {
    fetch("../includes/actions/actionPlayers.php?id=" + friendid + "&action=denyFriend")
    .then(res => res.json())
        .then(data => {
            if (data.clear) {
                setTimeout(() => {
                    document.querySelector("#demandes").innerHTML = "";
                }, 2000)
            }
        })
    document.querySelector("#d" + friendid + " .actions").innerHTML = "Demande refusée";
    setTimeout(() => {
        document.querySelector("#d" + friendid).innerHTML = "";
        document.querySelector("#d" + friendid).classList.remove("demande");
    }, 2000);
}

function undoDemande(notifid, notifFriendid) {
    fetch("../includes/actions/actionPlayers.php?id=" + notifid + "&action=undo&friend=" + notifFriendid)
        .then(res => res.json())
        .then(data => {
            if (data.clear) {
                setTimeout(() => {
                    document.querySelector("#demandes").innerHTML = "";
                }, 2000)
            }
        })
    document.querySelector("#d" + notifid + " .actions").innerHTML = "La demande à été retirée";
    setTimeout(() => {
        document.querySelector("#d" + friendid).innerHTML = "";
        document.querySelector("#d" + notifid).classList.remove("demande");
    }, 2000);
}

function searchPlayers() {
    let searching = document.querySelector("#searchbar").value.trim();
    fetch("../includes/actions/actionRechercheAmi.php?search=" + searching)
        .then(res => res.text())
        .then(html => {
            document.querySelector("#playersList").innerHTML = html;
        });
}

function addFriendReco(id, action, event) {
    let demande = document.querySelector("#searching [data-id='" + id + "']");
    demande.innerHTML = "";
    demande.classList.remove("demande");
    interactPlayer(id, action, event);
}


// --- --- --- JS de l'interface des messages --- --- --- //

function initMessagesListener() {
    let friends = document.querySelectorAll(".amis")
    friends.forEach(f => {
        f.addEventListener('click', () => {
            let oldselect = document.querySelector("#selected");
            if (oldselect !== null) {
                oldselect.id = "";
            }
            f.id = "selected";
            f.classList.remove("notifier");
            let selectId = f.dataset.id;
            loadMessages(selectId);
            document.querySelector("#en-tête-message").textContent = f.textContent;
            document.querySelector(".sendMessageButton").dataset.id = selectId;
        });
    });

    document.querySelector('.sendMessageButton').addEventListener('click', e => {
        let content = document.querySelector('#tfSendMessage').value.trim();
        let id = document.querySelector('.sendMessageButton').dataset.id;
        if (content !== '') {
            sendMessage(id, content, e);
        }
    });

    const tfContentToSend = document.querySelector("#tfSendMessage")
    const btSend = document.querySelector('.sendMessageButton');

    tfContentToSend.addEventListener('keydown', e => {
        if(e.code == 'Enter'){
            const content = tfContentToSend.value.trim();
            const id = btSend.dataset.id;
            if(!(content == '')){
                sendMessage(id, content);
            }
        }
    })
}

function loadMessages(id) {
    let message = document.querySelector("#message");
    let divMessage = document.querySelector('#message');
    fetch("../includes/actions/actionGetMessages.php?id=" + id)
        .then(res => res.json())
        .then(data => {
            message.innerHTML = data.html;
            divMessage.scrollTop = divMessage.scrollHeight;
        });
}

function sendMessage(id, content, event) {
    fetch("../includes/actions/actionSendMessage.php", { //permet d'envoyer un message vers la personne avec qui on communique
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: "id=" + encodeURIComponent(id) +
            "&content=" + encodeURIComponent(content)
    })
        .then(() => {
            loadMessages(id);
            document.querySelector('#tfSendMessage').value = "";
            if (socket && socket.readyState === WebSocket.OPEN) {
                socket.send(JSON.stringify({
                    type: "send_message",
                    from: myId,
                    to: friendId
                }));
            }

        });
    event.stopPropagation();
}

function changeFriendToMessage(id) { //Permet de changer avec qui on communique par mesage ( cliquant sur lui dans la barre latéral)
    document.location.href = "messages.php?friendInfo=" + id; //Information en $_GET
    currentConversationId = id;
}

function clearMessageNotif() {
    const simple = document.getElementById("messageSimple");
    const notif = document.getElementById("messageNotif");

    if (simple) simple.classList.remove("hidden");
    if (notif) notif.classList.add("hidden");
}



// --- --- --- JS de l'interface des saisons --- --- --- //

let timer = -1;
function startTimerSaison() {
    let heure = Number(document.querySelector("#heures").textContent);
    let minute = Number(document.querySelector("#minutes").textContent);
    let seconde = Number(document.querySelector("#secondes").textContent);
    let retenu = 0
    timer = setInterval(() => {
        seconde = (seconde - 1);
        if (seconde === -1) {
            seconde = 59;
            retenu = 1;
        }
        minute = minute - retenu;
        retenu = 0;
        if (minute === -1) {
            minute = 59;
            retenu = 1;
        }
        heure = heure - retenu

        if (heure === 0 && minute === 0 && seconde === 0) {
        } else {
            document.querySelector("#heures").textContent = heure;
            document.querySelector("#minutes").textContent = minute;
            document.querySelector("#secondes").textContent = seconde;
        }
    }, 1000);
}

function stopTimerSaison() {
    clearInterval(timer);
}


// --- --- --- JS de l'interface upgradeField --- --- --- //

function upgradeEmploye(event, id, type) {
    fetch("../includes/actions/actionUpgradeField.php?id=" + id + "&action=employe" + "&type=" + type + "")
        .then(res => res.text())
        .then(html => {
            document.getElementById("notifUpgradeField" + id).innerHTML = html;
            updateSolde(id)
            openUpgradeFieldPopup(id, type);
        });
    event.stopPropagation();
}

function upgradeArroseurAuto(event, id, type) {
    fetch("../includes/actions/actionUpgradeField.php?id=" + id + "&action=arrosageAuto" + "&type=" + type + "")
        .then(res => res.text())
        .then(html => {
            document.getElementById("notifUpgradeField" + id).innerHTML = html;
            updateSolde(id)
            openUpgradeFieldPopup(id, type)
        });
    event.stopPropagation();
}

// --- --- --- JS de l'interface vente --- --- --- //

function initVentesListener() {
    document.querySelector("#liste-ventes").addEventListener("click", (e) => {
        const notifHandler = e.currentTarget.parentElement.querySelector(".notifHandler");

        const sellDiv = e.target.parentElement;

        if (e.target.classList.contains("max-value-button")) {
            const input = sellDiv.querySelector("input");
            input.value = input.max;
        } else if (e.target.tagName === "BUTTON") {
            fetch("../includes/actions/actionSell.php?id=" + sellDiv.id + "&qte=" + sellDiv.querySelector("input").value)
                .then(res => res.json())
                .then(data => {

                    notifHandler.innerHTML = data.html;

                    let notifSolde = notifHandler.querySelector(".notifSolde");
                    if (notifSolde && notifSolde.textContent.trim() !== "") {
                        let credit = Number(notifSolde.textContent.trim().substring(1));
                        let solde = Number(document.querySelector("#solde-player").textContent.trim().replaceAll(" ", ""));
                        document.querySelector("#solde-player").textContent = reverse(reverse(String(solde + credit)).match(/.{1,3}/g).join(" "));
                    }

                    let chgmtStock = parseInt(notifHandler.querySelector(".notif").textContent);
                    if (!isNaN(chgmtStock)) {
                        const stockFinal = parseInt(sellDiv.querySelector(".stock-vente").textContent.substring(11)) + chgmtStock;
                        sellDiv.querySelector(".stock-vente").textContent = "En stock : " + stockFinal;
                        sellDiv.querySelector("input").max = String(stockFinal);

                        let stockCapa = document.querySelector("#stockCapacity").textContent.split("/");
                        document.querySelector("#stockCapacity").textContent = parseInt(stockCapa[0]) + chgmtStock + "/" + stockCapa[1];
                    }

                    if (data.changeTuto) {
                        openTuto(new Event('click'));
                    }

                    if (data.levelUp) {
                        updateDisponibleSeed();
                        openInterface('levelUp', e);
                    }
                })
        }
    })
}

async function addChart() {
    let response = await fetch("../includes/actions/actionHistPrix.php")

    let datasets = await response.json();

    new Chart(document.querySelector("#liste-prix canvas"), {
        type: "line",
        data: {
            labels: ["J-8", "J-7", "J-6", "J-5", "J-4", "J-3", "J-2", "J-1", "J"],
            datasets: datasets
        },
        options: {
            scales: {
                y: {
                    beginAtZero: true
                }
            },
            maintainAspectRatio: false
        }
    });
}