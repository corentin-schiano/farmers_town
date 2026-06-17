let socket = null;

async function startWebSocket() {
  try {
    const response = await fetch('../includes/actions/actionGetPlayerId.php');
    const data = await response.json();

    if (!data.success) return;

    console.log(data)

    const userId = data.userId;

    new WebSocket("wss://farmerstown.titouancarbon.uk/");
    //socket = new WebSocket("ws://localhost:8000");

    setInterval(() => {
      if (socket.readyState === WebSocket.OPEN) {
        socket.send(JSON.stringify({ type: "ping" }));
      }
    }, 30000);

    socket.onopen = () => {
      socket.send(JSON.stringify({
        type: "auth",
        userId: userId
      }));
    };

    socket.onmessage = (event) => {
      const msg = JSON.parse(event.data);

      if (msg.type === "new_message") {

        if (currentConversationId == msg.from) { //Si conversation ouverte
          loadMessages(msg.from);
        }
        else {
          showMessageNotif();
        }

      }
    };


    socket.onclose = () => {
      setTimeout(startWebSocket, 2000);
    };

  } catch (e) {
    console.error(e);
  }
}

function showMessageNotif() {
  const simple = document.getElementById("messageSimple");
  const notif = document.getElementById("messageNotif");

  if (simple) simple.classList.add("hidden");
  if (notif) notif.classList.remove("hidden");
}

startWebSocket();
