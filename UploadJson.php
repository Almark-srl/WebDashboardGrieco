<?php require_once __DIR__ . '/auth_check.php'; ?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carica JSON Manualmente</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tabulator/5.5.2/css/tabulator.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css"> <!-- Collegamento al CSS esterno -->
</head>
<body>
    <header class="header">
        <h1>Carica JSON Manualmente</h1>
    </header>

    <div class="container">
        <div id="dropArea" class="dropzone">
            Trascina qui il tuo file JSON<br>o clicca per selezionare
            <input type="file" id="fileInput" accept=".json" style="display: none;">
        </div>
        <label for="agentCodeSelect">Seleziona il codice agente:</label>
        <select id="agentCodeSelect" required>
            <option value="">Seleziona</option>
            <option value="AG046">AG046</option>
            <option value="AG022">AG022</option>
        </select>
        <ul id="fileList" class="file-list"></ul>
        <button id="uploadButton">Carica JSON</button>
        <div id="message"></div>
        <button class="back-button" onclick="location.href='index.php'">Torna alla Dashboard</button>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const dropArea = document.getElementById('dropArea');
            const fileInput = document.getElementById('fileInput');
            const fileList = document.getElementById('fileList');
            const uploadButton = document.getElementById('uploadButton');
            const messageDiv = document.getElementById('message');
            const agentCodeSelect = document.getElementById('agentCodeSelect');

            let selectedFiles = [];

            // Prevenire i comportamenti di default del drag & drop
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                dropArea.addEventListener(eventName, preventDefaults, false);
                document.body.addEventListener(eventName, preventDefaults, false);
            });

            function preventDefaults (e) {
                e.preventDefault();
                e.stopPropagation();
            }

            // Evidenziare l'area di drop quando un file è sopra di essa
            ['dragenter', 'dragover'].forEach(eventName => {
                dropArea.addEventListener(eventName, () => dropArea.classList.add('highlight'), false);
            });

            ['dragleave', 'drop'].forEach(eventName => {
                dropArea.addEventListener(eventName, () => dropArea.classList.remove('highlight'), false);
            });

            dropArea.addEventListener('drop', handleDrop, false);

            // Apertura del selettore di file quando si clicca sulla dropzone
            dropArea.addEventListener('click', () => {
                fileInput.click();
            });

            // Gestione della selezione dei file tramite input
            fileInput.addEventListener('change', (e) => {
                const files = e.target.files;
                handleFiles(files);
                fileInput.value = ''; // Reset dell'input file
            });

            function handleDrop(e) {
                const files = e.dataTransfer.files;
                handleFiles(files);
            }

            function handleFiles(files) {
                for (let file of files) {
                    if (validateFile(file)) {
                        selectedFiles.push(file);
                    }
                }
                updateFileList();
            }

            function validateFile(file) {
                const validExtensions = ['.json'];
                const fileExt = file.name.substring(file.name.lastIndexOf('.')).toLowerCase();
                if (validExtensions.includes(fileExt)) {
                    if (!selectedFiles.some(f => f.name === file.name && f.size === file.size)) {
                        return true;
                    } else {
                        alert(`Il file "${file.name}" è già stato aggiunto.`);
                        return false;
                    }
                } else {
                    alert(`Il file "${file.name}" ha un formato non supportato. Seleziona un file JSON.`);
                    return false;
                }
            }

            function updateFileList() {
                fileList.innerHTML = '';
                selectedFiles.forEach((file, index) => {
                    const li = document.createElement('li');
                    li.textContent = file.name;
                    const removeBtn = document.createElement('button');
                    removeBtn.textContent = 'Rimuovi';
                    removeBtn.classList.add('remove-btn');
                    removeBtn.addEventListener('click', () => {
                        selectedFiles.splice(index, 1);
                        updateFileList();
                    });
                    li.appendChild(removeBtn);
                    fileList.appendChild(li);
                });
            }

            uploadButton.addEventListener('click', async () => {
                const agentCode = agentCodeSelect.value;
                if (!agentCode) {
                    showMessage('Seleziona un codice agente prima di caricare.');
                    return;
                }

                if (selectedFiles.length === 0) {
                    showMessage('Nessun file selezionato per il caricamento.');
                    return;
                }

                uploadButton.disabled = true;
                messageDiv.textContent = 'Caricamento in corso...';
                const formData = new FormData();

                // Genera timestamp nel formato richiesto
                const now = new Date();
                const timestamp = `${now.getFullYear()}${String(now.getMonth() + 1).padStart(2, '0')}${String(now.getDate()).padStart(2, '0')}${String(now.getHours()).padStart(2, '0')}${String(now.getMinutes()).padStart(2, '0')}${String(now.getSeconds()).padStart(2, '0')}`;

                // Rinomina ogni file in "aaammgghhmmss_codiceAgente.json"
                for (let file of selectedFiles) {
                    const newFilename = `${timestamp}_${agentCode}.json`;
                    formData.append('file', file, newFilename);
                    formData.append('filename', newFilename);
                }

                try {
                    const response = await fetch('ReceiveJson.php', {
                        method: 'POST',
                        body: formData
                    });

                    const result = await response.text();
                    showMessage(result);
                    selectedFiles = [];
                    updateFileList();
                } catch (error) {
                    showMessage(`Errore durante il caricamento: ${error.message}`);
                    console.error(error);
                } finally {
                    uploadButton.disabled = false;
                }
            });

            function showMessage(msg) {
                messageDiv.textContent = msg;
            }
        });
    </script>
</body>
</html>
