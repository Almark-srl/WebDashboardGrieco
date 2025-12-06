<?php require_once __DIR__ . '/auth_check.php'; ?>

<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tracciati Fornitori</title>
  <style>
    body { font-family: Arial, sans-serif; }
    .container { width: 80%; margin: auto; padding: 20px; }
    h2 { text-align: center; }
    .form-container { margin-top: 20px; }
    label, input { display: block; margin: 5px 0; }
    .field-group { display: flex; gap: 10px; margin-bottom: 10px; }
    button { padding: 10px; background-color: #4CAF50; color: white; border: none; cursor: pointer; }
    button:hover { background-color: #45a049; }
    #fornitori-list { margin-top: 20px; }
    .fornitore-item { padding: 10px; border: 1px solid #ddd; margin-bottom: 5px; cursor: pointer; }
    .delete-btn { background-color: #f44336; color: white; padding: 5px; cursor: pointer; }
  </style>
</head>
<body>
  <div class="container">
    <h2>Tracciati Fornitori</h2>
    <div id="fornitori-list">
      <h3>Tracciati salvati</h3>
      <div id="saved-fornitori"></div>
    </div>
    <div id="config" class="form-container" style="display:none;">
      <h3>Configura le colonne per <span id="fornitore-name"></span></h3>
      <div class="field-group">
        <label for="ean">EAN (Lettera colonna)</label>
        <input type="text" id="ean" maxlength="1">
      </div>
      <div class="field-group">
        <label for="descrizione">Descrizione (Lettera colonna)</label>
        <input type="text" id="descrizione" maxlength="1">
      </div>
      <div class="field-group">
        <label for="famiglia">Famiglia Merceologica (Lettera colonna)</label>
        <input type="text" id="famiglia" maxlength="1">
      </div>
      <div class="field-group">
        <label for="linea">Linea Merceologica (Lettera colonna)</label>
        <input type="text" id="linea" maxlength="1">
      </div>
      <div class="field-group">
        <label for="marca">Marca (Lettera colonna)</label>
        <input type="text" id="marca" maxlength="1">
      </div>
      <div class="field-group">
        <label for="pezzi">Pz x ct (Lettera colonna)</label>
        <input type="text" id="pezzi" maxlength="1">
      </div>
      <div class="field-group">
        <label for="prezzo">Prezzo (Lettera colonna)</label>
        <input type="text" id="prezzo" maxlength="1">
      </div>
      <button onclick="saveConfig()">Salva Configurazione</button>
    </div>
    <button onclick="addNewFornitore()">Aggiungi Nuovo Fornitore</button>
  </div>

  <script>
    const config = {};

    window.onload = loadConfigurations;

    async function loadConfigurations() {
      try {
        const response = await fetch("ConfigurazioneFornitori/LoadAndSaveConfig.php?action=load");
        const data = await response.json();
        Object.assign(config, data);
        displaySavedFornitori();
      } catch (e) {
        console.log("Nessun file JSON trovato o errore nel caricamento.");
      }
    }

    function addNewFornitore() {
      const fornitoreName = prompt("Inserisci il nome del fornitore:");
      if (fornitoreName && !config[fornitoreName]) {
        config[fornitoreName] = {};
        document.getElementById("fornitore-name").innerText = fornitoreName;
        clearFields();
        document.getElementById("config").style.display = "block";
      } else {
        alert("Nome del fornitore non valido o già esistente.");
      }
    }

    function clearFields() {
      document.getElementById("ean").value = "";
      document.getElementById("descrizione").value = "";
      document.getElementById("famiglia").value = "";
      document.getElementById("linea").value = "";
      document.getElementById("marca").value = "";
      document.getElementById("pezzi").value = "";
      document.getElementById("prezzo").value = "";
    }

    function saveConfig() {
      const fornitoreName = document.getElementById("fornitore-name").innerText;
      config[fornitoreName] = {
        EAN: document.getElementById("ean").value.toUpperCase(),
        Descrizione: document.getElementById("descrizione").value.toUpperCase(),
        "Famiglia Merceologica": document.getElementById("famiglia").value.toUpperCase(),
        "Linea Merceologica": document.getElementById("linea").value.toUpperCase(),
        Marca: document.getElementById("marca").value.toUpperCase(),
        "Pz x ct": document.getElementById("pezzi").value.toUpperCase(),
        Prezzo: document.getElementById("prezzo").value.toUpperCase()
      };

      fetch("ConfigurazioneFornitori/LoadAndSaveConfig.php?action=save", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(config)
      })
      .then(response => response.json())
      .then(data => {
        alert(data.message);
        displaySavedFornitori();
        document.getElementById("config").style.display = "none";
      })
      .catch(error => console.error("Errore:", error));
    }

    function displaySavedFornitori() {
      const container = document.getElementById("saved-fornitori");
      container.innerHTML = '';
      for (const fornitore in config) {
        const item = document.createElement("div");
        item.className = "fornitore-item";
        item.innerHTML = `
          <strong>${fornitore}</strong>
          <span class="delete-btn" onclick="deleteFornitore('${fornitore}')">Elimina</span>
          <button onclick="editFornitore('${fornitore}')">Modifica</button>
        `;
        container.appendChild(item);
      }
    }

    function editFornitore(fornitoreName) {
      document.getElementById("fornitore-name").innerText = fornitoreName;
      const fornitoreConfig = config[fornitoreName];
      document.getElementById("ean").value = fornitoreConfig.EAN || "";
      document.getElementById("descrizione").value = fornitoreConfig.Descrizione || "";
      document.getElementById("famiglia").value = fornitoreConfig["Famiglia Merceologica"] || "";
      document.getElementById("linea").value = fornitoreConfig["Linea Merceologica"] || "";
      document.getElementById("marca").value = fornitoreConfig.Marca || "";
      document.getElementById("pezzi").value = fornitoreConfig["Pz x ct"] || "";
      document.getElementById("prezzo").value = fornitoreConfig.Prezzo || "";
      document.getElementById("config").style.display = "block";
    }

    function deleteFornitore(fornitoreName) {
      if (confirm(`Sei sicuro di voler eliminare il tracciato per ${fornitoreName}?`)) {
        delete config[fornitoreName];
        displaySavedFornitori();
        fetch("ConfigurazioneFornitori/LoadAndSaveConfig.php?action=save", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify(config)
        }).catch(error => console.error("Errore:", error));
      }
    }
  </script>
</body>
</html>
