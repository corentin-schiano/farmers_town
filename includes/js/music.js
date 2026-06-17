
//activer le son
function musicPlay(){
    let bt = document.querySelector("#btMute>span");
    if(bt.textContent.trim() == "music_off"){
        document.querySelector("#music").muted = false;
        document.querySelector("#music").play();
        bt.textContent = "music_note";
    } else {
        document.querySelector("#music").muted = true;
        document.querySelector("#music").pause();
        document.querySelector("#music").currentTime = 0;
        bt.textContent = "music_off";
    }
}

const musique = document.querySelector("audio");
musique.volume = musique.dataset.volume;

function volumeUp() {
    fetch("../includes/actions/actionVolume.php?sens=up");
    if (musique.volume + 0.25 > 1) {
        musique.volume = 1;
    } else {
        musique.volume += 0.25;
    }
    document.querySelector("#volume").textContent = musique.volume*100 + " %";
}

function volumeDown() {
    fetch("../includes/actions/actionVolume.php?sens=down");
    if (musique.volume - 0.25 < 0) {
        musique.volume = 0;
    } else {
        musique.volume -= 0.25;
    }
    document.querySelector("#volume").textContent = musique.volume*100 + " %";
}