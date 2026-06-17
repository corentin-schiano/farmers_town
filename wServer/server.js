const fs = require('fs');
const https = require('https');
const WebSocket = require('ws');

const server = https.createServer({
  key: fs.readFileSync('/etc/letsencrypt/live/farmerstown.titouancarbon.uk/privkey.pem'),
  cert: fs.readFileSync('/etc/letsencrypt/live/farmerstown.titouancarbon.uk/fullchain.pem')
});

const wss = new WebSocket.Server({ server });

console.log("Serveur WebSocket lancé sur le port 8000");

// Map des utilisateurs connectés
const clients = new Map(); // userId -> socket

setInterval(() => {
  const showedData = [...clients.entries()].map(([userId, socket]) => ({
    userId: userId,
    state: socket.readyState,
  }));

  console.log(showedData);
}, 8000);

wss.on('connection', (ws) => {

  ws.on('message', (data) => {
    const msg = JSON.parse(data);

    // Quand l'utilisateur s'authentifie
    if (msg.type === 'auth') {
      ws.userId = msg.userId;
      clients.set(msg.userId, ws);
      //connectUser(ws.userId);
      console.log("Utilisateur " + ws.userId + " connecté");
    }

    // Quand il envoie un message à quelqu'un
    if (msg.type === 'send_message') {
      notifyUser(msg.to, {
        type: "new_message",
        from: msg.from
      });
    }
  });

  ws.on('close', () => {
    if (ws.userId) {
      //disconnectUser(ws.userId);
      clients.delete(ws.userId);
      console.log("Utilisateur " + ws.userId + " déconnecté");
    }
  });
});

// Fonction pour notifier un utilisateur
function notifyUser(userId, payload) {
  const ws = clients.get(userId);
  if (ws && ws.readyState === WebSocket.OPEN) {
    ws.send(JSON.stringify(payload));
  }
}

function connectUser(userId) {
  fetch(`/home/simu-economie-sae-main/wServer/includes/actions/actionPlayerOnline.php?action=connexion&userId=${userId}`)
    .catch(err => console.error("Erreur connectUser:", err));
}

function disconnectUser(userId) {
  fetch(`/home/simu-economie-sae-main/wServer/includes/actions/actionPlayerOnline.php?action=disconnection&userId=${userId}`)
    .catch(err => console.error("Erreur disconnectUser:", err));
}