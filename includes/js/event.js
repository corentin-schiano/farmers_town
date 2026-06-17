const eventPopUp = document.querySelector("#eventAlert");
const probaSeuil = 95;

setInterval(() => eventLauncher(), 600000);
function eventLauncher() {
    eventRandom = Math.round(Math.random() * 100);
    if (eventRandom > probaSeuil) {
        generateRandomEvent()
    }
}

function generateRandomEvent() {
    eventId = Math.round(Math.random() * 2);
    fetch("/includes/actions/actionEvent.php?eventId=" + eventId)
        .catch(() => {
            console.log("Erreur dans l'envoi des données");
        });
    fetch("/game/interfaces/eventPopUp.php?eventId=" + eventId)
        .then(res => res.text())
        .then(html => {
            eventPopUp.classList.remove("show", "hide");
            eventPopUp.innerHTML = html;
            eventPopUp.offsetHeight; //Force l'animation
            eventPopUp.classList.add("show");
        })
        .catch(() => {
            console.log("Erreur dans l'envoi des données");
        });
    setTimeout(() => closeEventPopUp(), 30000)
}

function closeEventPopUp() {
    eventPopUp.classList.remove("show");
    eventPopUp.classList.add("hide");

    setTimeout(() => {eventPopUp.innerHTML = ""}, 400);

}