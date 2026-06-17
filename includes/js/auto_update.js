(function () {
    'use strict';

    function timeToSeconds(hms) {
        if (!hms) return 0;
        let parts = String(hms).split(':').map(function (x) { return parseInt(x, 10); });
        if (parts.length !== 3 || parts.some(function (n) { return isNaN(n); })) return 0;
        return (parts[0] * 3600) + (parts[1] * 60) + parts[2];
    }

    function computeStage(datePlante, cultureTime) {
        if (!datePlante || !cultureTime) return null;
        let planted = new Date(String(datePlante).replace(' ', 'T'));
        if (isNaN(planted.getTime())) return null;
        let growSeconds = timeToSeconds(cultureTime);
        if (!growSeconds) return null;

        let elapsed = (Date.now() - planted.getTime()) / 1000;
        let pct = Math.floor((elapsed / growSeconds) * 100);
        if (pct < 0) pct = 0;
        if (pct > 100) pct = 100;

        return Math.trunc(pct / 25) * 25;
    }

    function updateOneField(f) {
        if (!f || typeof f.terrainid === 'undefined') return;

        if (f.terraintype == 1) {
            if (!f.culturename || !f.dateplante || !f.culturecultivetime) {
                let emptyContainer = document.querySelector('[data-terrain-id="' + String(f.terrainid) + '"]');
                if (!emptyContainer) return;
                let old = emptyContainer.querySelector('img.seed');
                if (old) old.remove();
                return;
            }

            let stage = computeStage(f.dateplante, f.culturecultivetime);
            if (stage === null) return;

            let container = document.querySelector('[data-terrain-id="' + String(f.terrainid) + '"]');
            if (!container) return;

            let img = container.querySelector('img.seed');
            if (!img) {
                img = document.createElement('img');
                img.className = 'seed';
                container.appendChild(img);
            }

            let baseSrc = '/assets/images/cultures/' + String(f.culturename) + '_' + String(stage) + '.png';
            img.src = baseSrc + '?v=' + Date.now(); // cache-buster
        
        } else if (f.terraintype == 2) {

            let stage = computeStage(f.dateplante, f.culturecultivetime);
            if (stage === null) return;

            let container = document.querySelector('[data-terrain-id="' + String(f.terrainid) + '"]');
            if (!container) return;

            let imgs = container.querySelectorAll("img.animal");
            let nbAnimals = imgs.length

            if (stage >= 50 && nbAnimals < 2){
                let img = document.createElement('img');
                img.className = 'animal';
                img.src = "../assets/images/animaux/" + f.culturename + ".png";
                img.alt = f.culturename;
                img.id = 'a2';
                container.insertBefore(img, container.querySelector(".upgradePopup"));
                clearTimersEnclo(container);
                addMotionAnimals(container);
            
            } else if (stage >=100 && nbAnimals < 3){
                let img = document.createElement('img');
                img.className = 'animal';
                img.src = "../assets/images/animaux/" + f.culturename + ".png";
                img.alt = f.culturename;
                img.id = 'a3';
                container.insertBefore(img, container.querySelector(".upgradePopup"));
                clearTimersEnclo(container);
                addMotionAnimals(container);
            }
        }
    }

    function refreshFields() {
        fetch('/game/ajax/update_fields.php', { cache: 'no-store', credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (json) {
                if (!json || !Array.isArray(json.fields)) return;
                json.fields.forEach(updateOneField);
            })
            .catch(() => {
                console.log("Erreur dans l'envoi des données");
            });
    }

    document.addEventListener('DOMContentLoaded', function () {
        refreshFields();
        setInterval(refreshFields, 2000);
    });
})();
