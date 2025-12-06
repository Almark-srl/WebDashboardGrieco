<?php require_once __DIR__ . '/auth_check.php'; ?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Convertitore Excel/CSV</title>
    <style>
        /* Stili esistenti */
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
        }
        #container {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        /* Prima Riga: Pulsante e Drag & Drop */
        #topRow {
            display: flex;
            flex-direction: row;
            gap: 20px;
            align-items: center;
            flex-wrap: wrap;
        }
        #resetButton {
            padding: 10px 20px;
            font-size: 16px;
            cursor: pointer;
            flex-shrink: 0;
            background-color: #dc3545;
            color: white;
            border: none;
            border-radius: 5px;
        }
        #resetButton:hover {
            background-color: #c82333;
        }
        #dropArea {
            flex-grow: 1;
            border: 2px dashed #ccc;
            border-radius: 10px;
            padding: 10px;
            min-height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-sizing: border-box;
            transition: background-color 0.3s, border-color 0.3s;
            cursor: pointer;
            position: relative;
        }
        #dropArea.highlight {
            border-color: #007BFF;
            background-color: #f0f8ff;
        }
        #dropArea p {
            margin: 0;
            text-align: center;
            color: #666;
        }
        /* Nascondi l'input file */
        #fileInput {
            display: none;
        }
        /* Terza Riga: Nome del File di Output */
        #outputFilenameDisplay {
            font-size: 20px;
            font-weight: bold;
            color: #fff;
            background-color: #28a745;
            padding: 10px;
            border-radius: 5px;
            text-align: center;
            display: none;
            position: relative;
        }
        #outputFilenameDisplay span {
            cursor: pointer;
            text-decoration: underline;
        }
        #outputFilenameDisplay span:hover {
            color: #e0e0e0;
        }
        #outputFilenameDisplay button {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background-color: #ffc107;
            border: none;
            padding: 5px 10px;
            border-radius: 5px;
            cursor: pointer;
            color: #000;
        }
        #outputFilenameDisplay button:hover {
            background-color: #e0a800;
        }
        /* Seconda Riga: Anteprima */
        #previewArea {
            border: 2px solid #007BFF;
            border-radius: 10px;
            padding: 10px;
            height: 400px;
            overflow: auto;
            box-sizing: border-box;
        }
        #previewArea p {
            margin-bottom: 10px;
            font-weight: bold;
            color: #007BFF;
        }
        #previewTable {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
            word-break: break-word;
        }
        th {
            background-color: #f2f2f2;
            cursor: pointer;
        }
        /* Evidenziazione delle colonne e riga selezionate */
        .codiceColHeader {
            background-color: #ffd700 !important;
        }
        .codiceColCell {
            background-color: #fffacd !important;
        }
        .quantitaColHeader {
            background-color: #ffa500 !important;
        }
        .quantitaColCell {
            background-color: #ffdead !important;
        }
        .pezziPerCartoneColHeader {
            background-color: #90ee90 !important;
        }
        .pezziPerCartoneColCell {
            background-color: #d0f0c0 !important;
        }
        .selectedRow {
            background-color: #d1ffd1 !important;
        }
        /* Pulsanti aggiuntivi */
        .additional-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        #importaOrdiniButton, #scaricaLogButton {
            padding: 10px 20px;
            font-size: 16px;
            cursor: pointer;
            background-color: #28a745;
            color: white;
            border: none;
            border-radius: 5px;
        }
        #importaOrdiniButton:hover, #scaricaLogButton:hover {
            background-color: #218838;
        }
        /* Pulsanti di selezione */
        #selectionButtons {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
            flex-wrap: wrap;
        }
        #selectionButtons button {
            padding: 10px 15px;
            font-size: 16px;
            cursor: pointer;
            background-color: #6c757d;
            color: white;
            border: none;
            border-radius: 5px;
        }
        #selectionButtons button.active {
            background-color: #007BFF;
        }
        #selectionButtons button:hover {
            background-color: #5a6268;
        }
        #pezziPerCartoneCheckbox {
            margin-left: 10px;
            transform: scale(1.5);
            vertical-align: middle;
        }
        #pezziPerCartoneLabel {
            font-size: 16px;
            margin-left: 5px;
            vertical-align: middle;
        }
        /* Modal Styles */
        .modal {
            display: none; 
            position: fixed; 
            z-index: 1000; 
            left: 0;
            top: 0;
            width: 100%; 
            height: 100%; 
            overflow: auto; 
            background-color: rgba(0,0,0,0.4); 
        }
        .modal-content {
            background-color: #fefefe;
            margin: 5% auto; 
            padding: 20px;
            border: 1px solid #888;
            width: 90%;
            max-width: 600px; 
            border-radius: 10px;
            box-sizing: border-box;
        }
        .modal-content h3 {
            margin-top: 0;
            color: #007BFF;
        }
        .modal-content label {
            display: block;
            margin-top: 10px;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .modal-content textarea, .modal-content input, .modal-content button, .modal-content select {
            width: 100%;
            padding: 12px;
            box-sizing: border-box;
            margin-bottom: 10px;
        }
        .modal-content textarea {
            resize: vertical;
            height: 100px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        .modal-content button {
            cursor: pointer;
            background-color: #007BFF;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
        }
        .modal-content button:hover {
            background-color: #0056b3;
        }
        /* Layout per Modal di Modifica */
        #editModal .filename-options {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
            flex-wrap: wrap;
        }
        #editModal .filename-options button {
            flex: 0 0 auto;
            padding: 10px 15px;
            background-color: #17a2b8;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        #editModal .filename-options button:hover {
            background-color: #117a8b;
        }
        #editModal .filename-options input {
            flex-grow: 1;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 5px;
            min-width: 150px;
        }
        /* Stili per la lista dei clienti nel modal */
        #clienteList, #editClienteList {
            max-height: 300px;
            overflow-y: auto;
            margin-top: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            padding: 5px;
        }
        .result-item {
            background-color: #fff;
            padding: 10px;
            margin-bottom: 5px;
            border-bottom: 1px solid #ddd;
            cursor: pointer;
        }
        .result-item:hover {
            background-color: #f9f9f9;
        }
        #filter-input, #edit-filter-input {
            width: 100%;
            padding: 10px;
            font-size: 16px;
            box-sizing: border-box;
            margin-bottom: 10px;
        }
        /* Responsive Design */
        @media (max-width: 768px) {
            #topRow {
                flex-direction: column;
            }
            #dropArea {
                width: 100%;
            }
            #resetButton {
                width: 100%;
            }
            #outputFilenameDisplay {
                font-size: 18px;
            }
            #previewArea {
                height: 250px;
            }
            .additional-buttons {
                flex-direction: column;
            }
            #importaOrdiniButton, #scaricaLogButton {
                width: 100%;
            }
            #editModal .filename-options {
                flex-direction: column;
                align-items: stretch;
            }
            #editModal .filename-options button, 
            #editModal .filename-options input {
                width: 100%;
            }
            .modal-content textarea {
                height: 80px;
            }
        }
    </style>
    <!-- Include SheetJS library -->
    <script src="https://cdn.sheetjs.com/xlsx-latest/package/dist/xlsx.full.min.js"></script>
</head>
<body>
    <div id="container">
        <div id="topRow">
            <button id="resetButton">Resetta la pagina</button>
            <div id="dropArea" tabindex="0" aria-label="Area di trascinamento o clic per selezionare un file">
                <p>Trascina qui il tuo file Excel o CSV<br>o clicca per selezionare</p>
                <input type="file" id="fileInput" accept=".csv, .xls, .xlsx">
            </div>
        </div>
        <!-- Nome del File di Output -->
        <div id="outputFilenameDisplay">
            Nome del file elaborato: <span id="suggestedFilename">--</span>
            <button id="editFilenameButton">Modifica</button>
        </div>
        <div id="previewArea">
            <p>Anteprima del file caricato: <span id="inputFilename">--</span></p>
            <!-- Pulsanti di selezione -->
            <div id="selectionButtons">
                <button id="selectCodiceButton">Selezione Codice/Ean</button>
                <button id="selectQuantitaButton">Selezione Q.tà</button>
                <button id="selectRowButton">Selezione 1a riga prodotto</button>
                <label id="pezziPerCartoneLabel">
                    <input type="checkbox" id="pezziPerCartoneCheckbox"> Quantità in pezzi
                </label>
                <button id="manageCanvassButton">Gestisci Canvass/Quantità</button>
            </div>
            <table id="previewTable">
                <!-- Anteprima dei dati -->
            </table>
        </div>
        <!-- Pulsanti aggiuntivi -->
        <div class="additional-buttons">
            <button id="importaOrdiniButton">Importa Ordini</button>
            <button id="scaricaLogButton">Scarica Log</button>
        </div>
    </div>

    <!-- Modal per selezionare il Cliente -->
    <div id="codiceClienteModal" class="modal">
        <div class="modal-content">
            <h3>Seleziona il Cliente</h3>
            <input type="text" id="filter-input" placeholder="Filtra per qualsiasi campo...">
            <div id="clienteList">
                <!-- Lista dei clienti caricati dinamicamente -->
            </div>
        </div>
    </div>

    <!-- Modal per inserire i commenti -->
    <div id="commentModal" class="modal">
        <div class="modal-content">
            <h3>Inserisci i Commenti (Opzionale)</h3>
            <label for="commentoInterno">Commento Interno Ordine:</label>
            <textarea id="commentoInterno" placeholder="Inserisci commento interno"></textarea>
            <label for="commentoTrasportatore">Commento Trasportatore Ordine:</label>
            <textarea id="commentoTrasportatore" placeholder="Inserisci commento trasportatore">Per il controllo/conteggio colli allo scarico è TASSATIVA la prenotazione telefonica almeno 24 ore prima per consentire la presenza del personale necessario</textarea>
            <button id="submitComments">Conferma</button>
        </div>
    </div>

    <!-- Modal per modificare il nome del file di output e il codice cliente -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <h3>Modifica il Codice Cliente e il Nome del File di Output</h3>
            <label>Modifica Codice Cliente:</label>
            <input type="text" id="edit-filter-input" placeholder="Filtra per qualsiasi campo...">
            <div id="editClienteList">
                <!-- Lista dei clienti caricati dinamicamente -->
            </div>
            <label>Modifica Nome del File:</label>
            <div class="filename-options">
                <button id="editCanvassButton">Canvass</button>
                <input type="number" id="editVolantinoInput" placeholder="Volantino (es. 22 o 23)" min="0">
            </div>
            <button id="submitEdit">Salva</button>
        </div>
    </div>

    <!-- Modal per gestire il Canvass e le Quantità per Cartone -->
    <div id="canvassModal" class="modal">
        <div class="modal-content">
            <h3>Gestione Canvass e Quantità per Cartone</h3>
            <p>Il database è stato aggiornato il: <span id="dbLastUpdate">--/--/----</span></p>
            <p>Vuoi utilizzare i dati del Canvass dal database o caricare un nuovo file?</p>
            <div>
                <input type="checkbox" id="useCanvassForCodice" checked>
                <label for="useCanvassForCodice">Utilizza il Canvass per convertire EAN in Codice Prodotto</label>
            </div>
            <div>
                <input type="checkbox" id="useCanvassForQuantita" checked>
                <label for="useCanvassForQuantita">Utilizza il Canvass per ottenere la Quantità per Cartone</label>
            </div>
            <button id="useDbCanvassButton">Usa Canvass dal Database</button>
            <button id="uploadCanvassButton">Carica Nuovo File Canvass</button>
        </div>
    </div>

    <!-- Modal per caricare il Canvass in vigore -->
    <div id="canvassUploadModal" class="modal">
        <div class="modal-content">
            <h3>Carica il Canvass in Vigore</h3>
            <p>Per procedere, carica il file del Canvass in Vigore (Excel):</p>
            <input type="file" id="canvassInput" accept=".xls, .xlsx">
            <button id="submitCanvass">Conferma</button>
        </div>
    </div>

    <script>
        // Variabili e elementi DOM
        const dropArea = document.getElementById('dropArea');
        const fileInput = document.getElementById('fileInput');
        const previewTable = document.getElementById('previewTable');
        const resetButton = document.getElementById('resetButton');
        const commentModal = document.getElementById('commentModal');
        const submitComments = document.getElementById('submitComments');
        const editModal = document.getElementById('editModal');
        const submitEdit = document.getElementById('submitEdit');
        const editVolantinoInput = document.getElementById('editVolantinoInput');
        const editCanvassButton = document.getElementById('editCanvassButton');
        const suggestedFilenameDisplay = document.getElementById('suggestedFilename');
        const editFilenameButton = document.getElementById('editFilenameButton');
        const codiceClienteModal = document.getElementById('codiceClienteModal');
        const outputFilenameDisplay = document.getElementById('outputFilenameDisplay');
        const inputFilenameDisplay = document.getElementById('inputFilename');
        const importaOrdiniButton = document.getElementById('importaOrdiniButton');
        const scaricaLogButton = document.getElementById('scaricaLogButton');
        const filterInput = document.getElementById('filter-input');
        const clienteList = document.getElementById('clienteList');
        const editFilterInput = document.getElementById('edit-filter-input');
        const editClienteList = document.getElementById('editClienteList');
        const canvassModal = document.getElementById('canvassModal');
        const dbLastUpdateDisplay = document.getElementById('dbLastUpdate');
        const useDbCanvassButton = document.getElementById('useDbCanvassButton');
        const uploadCanvassButton = document.getElementById('uploadCanvassButton');
        const canvassUploadModal = document.getElementById('canvassUploadModal');
        const canvassInput = document.getElementById('canvassInput');
        const submitCanvass = document.getElementById('submitCanvass');
        const pezziPerCartoneCheckbox = document.getElementById('pezziPerCartoneCheckbox');
        const pezziPerCartoneLabel = document.getElementById('pezziPerCartoneLabel');
        const manageCanvassButton = document.getElementById('manageCanvassButton');
        const useCanvassForCodice = document.getElementById('useCanvassForCodice');
        const useCanvassForQuantita = document.getElementById('useCanvassForQuantita');

        const selectCodiceButton = document.getElementById('selectCodiceButton');
        const selectQuantitaButton = document.getElementById('selectQuantitaButton');
        const selectRowButton = document.getElementById('selectRowButton');

        let workbook;
        let outputFilename = '';
        let codiceCliente = '';
        let conversionLog = [];
        let colonnaCodice = 1;
        let colonnaQuantita = 2;
        let colonnaPezziPerCartone = null;
        let startingRow = 1;
        let jsonDataPreview = [];
        let selectionMode = '';
        let listinoWorkbook = null;
        let canvassData = null;
        let useDatabaseCanvass = false;
        let quantitaInPezzi = false;
        let useCanvassForCodiceFlag = true;
        let useCanvassForQuantitaFlag = true;

        // Ottieni l'anno corrente
        const currentYear = new Date().getFullYear();

        // Funzioni per il drag & drop
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropArea.addEventListener(eventName, preventDefaults, false);
            document.body.addEventListener(eventName, preventDefaults, false);
        });

        function preventDefaults (e) {
            e.preventDefault();
            e.stopPropagation();
        }

        // Highlight drop area when item is dragged over it
        ['dragenter', 'dragover'].forEach(eventName => {
            dropArea.addEventListener(eventName, () => dropArea.classList.add('highlight'), false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropArea.addEventListener(eventName, () => dropArea.classList.remove('highlight'), false);
        });

        // Handle dropped files
        dropArea.addEventListener('drop', handleDrop, false);

        // Handle click on drop area to open file dialog
        dropArea.addEventListener('click', () => {
            fileInput.click();
        });

        // Handle file selection via input
        fileInput.addEventListener('change', (e) => {
            const files = e.target.files;
            if (files.length > 0) {
                handleFiles(files);
            }
        });

        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            handleFiles(files);
        }

        async function handleFiles(files) {
            if (files.length > 1) {
                alert('Per favore, carica un file alla volta.');
                return;
            }

            const file = files[0];
            const reader = new FileReader();

            reader.onload = function(event) {
                const data = event.target.result;
                let fileType = file.name.split('.').pop().toLowerCase();

                if (fileType === 'csv') {
                    workbook = XLSX.read(data, {type: 'binary'});
                } else if (fileType === 'xls' || fileType === 'xlsx') {
                    workbook = XLSX.read(data, {type: 'binary'});
                } else {
                    alert('Formato di file non supportato. Carica un file CSV o Excel.');
                    return;
                }

                // Reset delle variabili
                codiceCliente = '';
                outputFilename = '';
                suggestedFilenameDisplay.textContent = '--';
                outputFilenameDisplay.style.display = 'none';
                inputFilenameDisplay.textContent = file.name;
                colonnaCodice = 1;
                colonnaQuantita = 2;
                colonnaPezziPerCartone = null;
                startingRow = 1;
                listinoWorkbook = null;
                useDatabaseCanvass = false;
                quantitaInPezzi = false;
                pezziPerCartoneCheckbox.checked = false;
                useCanvassForCodiceFlag = true;
                useCanvassForQuantitaFlag = true;
                useCanvassForCodice.checked = true;
                useCanvassForQuantita.checked = true;

                // Estrae i dati per l'anteprima
                const firstSheetName = workbook.SheetNames[0];
                const worksheet = workbook.Sheets[firstSheetName];
                jsonDataPreview = XLSX.utils.sheet_to_json(worksheet, {header:1, defval: ''});

                // Mostra l'anteprima
                displayPreview(jsonDataPreview);

                // Mostra il modal per selezionare il Cliente
                codiceClienteModal.style.display = 'block';
                filterInput.value = '';
                filterInput.focus();
                displayClienteList(destinatariData, clienteList, filterInput);
            };

            if (file) {
                reader.readAsBinaryString(file);
            }
        }

        // Variabili e elementi DOM aggiuntivi per la lista dei clienti
        let destinatariData = [];

        // Funzione per caricare il JSON da un dato URL
        async function loadJSON(fileName) {
            try {
                const response = await fetch(fileName);
                if (!response.ok) {
                    throw new Error('File non trovato');
                }
                const data = await response.json();
                return data;
            } catch (error) {
                console.error(`Errore nel caricamento del JSON ${fileName}:`, error);
                return {};
            }
        }

        // Funzione per caricare e unire i dati dal nuovo database JSON
        async function fetchData() {
            try {
                const data = await loadJSON('AppData/db/NewGrieco.json');
                destinatariData = data.Destinatari || [];
                canvassData = data.Canvass || [];

                // Ottieni la data di ultimo aggiornamento
                let lastUpdate = 'N/A';
                if (canvassData.length > 0) {
                    lastUpdate = canvassData[0].DbDataAgg || 'N/A';
                }
                dbLastUpdateDisplay.textContent = lastUpdate;

                displayClienteList(destinatariData, clienteList, filterInput);
            } catch (error) {
                console.error('Errore durante il caricamento del file JSON:', error);
            }
        }

        // Carica i dati quando la pagina viene caricata
        window.onload = fetchData;

        // Funzione per mostrare la lista dei clienti
        function displayClienteList(destinatari, listContainer, inputFilter) {
            listContainer.innerHTML = '';

            if (destinatari.length === 0) {
                listContainer.innerHTML = '<p>Nessun risultato trovato</p>';
                return;
            }

            destinatari.forEach(dest => {
                const resultItem = document.createElement('div');
                resultItem.classList.add('result-item');
                resultItem.innerHTML = `
                    <p><strong>${dest.CodiceSede || 'N/A'}</strong> - ${dest.RagioneSocialeSede || 'N/A'}</p>
                    <p>${dest.Indirizzo || 'N/A'}, ${dest.Città || 'N/A'}, ${dest.Provincia || 'N/A'}</p>
                `;
                resultItem.addEventListener('click', () => {
                    codiceCliente = dest.CodiceSede || '';
                    if (listContainer === clienteList) {
                        codiceClienteModal.style.display = 'none';

                        // Determina il nome del file di output
                        determineOutputFilename();

                        // Carica i commenti associati al codice cliente
                        loadComments(codiceCliente);
                    } else if (listContainer === editClienteList) {
                        // Aggiorna il codice cliente
                        codiceCliente = dest.CodiceSede || '';
                        // Carica i commenti associati al nuovo codice cliente
                        loadComments(codiceCliente);
                    }
                });
                listContainer.appendChild(resultItem);
            });

            // Funzione per filtrare i dati dinamicamente con supporto per più parole chiave
            function filterData() {
                const filterValue = inputFilter.value.toLowerCase();
                const searchTerms = filterValue.split(' ').filter(term => term !== '');

                const filteredResults = destinatariData.filter(dest => {
                    return searchTerms.every(term => {
                        return Object.values(dest).some(value =>
                            String(value).toLowerCase().includes(term)
                        );
                    });
                });

                displayClienteList(filteredResults, listContainer, inputFilter);
            }

            // Evento per il campo di input del filtro
            inputFilter.addEventListener('input', filterData);
        }

        // Funzione per determinare il nome del file di output
        function determineOutputFilename() {
            const inputFileName = inputFilenameDisplay.textContent.toLowerCase();
            let suggestedFilename = "";

            if (inputFileName.includes('canvass')) {
                suggestedFilename = `${codiceCliente}_canvass`;
            } else if (inputFileName.includes('top50') || inputFileName.includes('top50speciale') || inputFileName.includes('nazionale')) {
                const regex = /\b\d{9}\b/;
                const match = inputFileName.match(regex);
                if (match) {
                    const codiceVolantino = match[0];
                    suggestedFilename = `${codiceCliente}_${codiceVolantino}`;
                }
            }

            if (suggestedFilename === "") {
                // Apri il editModal per permettere all'utente di inserire manualmente il nome del file
                editModal.style.display = 'block';
                editFilterInput.value = '';
                editVolantinoInput.value = '';
                editFilterInput.focus();
                displayClienteList(destinatariData, editClienteList, editFilterInput);
            } else {
                outputFilename = suggestedFilename;
                suggestedFilenameDisplay.textContent = `${outputFilename}.xlsx`;
                outputFilenameDisplay.style.display = 'block';
            }
        }

        // Handle edit filename button click
        editFilenameButton.addEventListener('click', () => {
            editModal.style.display = 'block';
            editFilterInput.value = '';
            editVolantinoInput.value = '';
            editFilterInput.focus();
            displayClienteList(destinatariData, editClienteList, editFilterInput);
        });

        // Handle submission in edit modal
        submitEdit.addEventListener('click', () => {
            // Controlla se è stato selezionato un codice cliente
            if (!codiceCliente) {
                alert('Per favore, seleziona un codice cliente.');
                return;
            }
            // Determina il nome del file in base alle scelte
            const suffix = editVolantinoInput.value.trim();
            if (suffix !== "") {
                if (isNaN(suffix)) {
                    alert('Il numero finale deve essere un numero valido.');
                    editVolantinoInput.focus();
                    return;
                }
                const paddedNumber = suffix.padStart(5, '0');
                outputFilename = `${codiceCliente}_${currentYear}${paddedNumber}`;
            } else {
                outputFilename = `${codiceCliente}_canvass`;
            }
            suggestedFilenameDisplay.textContent = `${outputFilename}.xlsx`;
            outputFilenameDisplay.style.display = 'block';
            editModal.style.display = 'none';
        });

        // Handle "Canvass" button click in Edit Modal
        editCanvassButton.addEventListener('click', () => {
            if (!codiceCliente) {
                alert('Per favore, seleziona un codice cliente.');
                return;
            }
            outputFilename = `${codiceCliente}_canvass`;
            suggestedFilenameDisplay.textContent = `${outputFilename}.xlsx`;
            outputFilenameDisplay.style.display = 'block';
            editModal.style.display = 'none';
        });

        // Handle click on the filename to start conversion
        suggestedFilenameDisplay.addEventListener('click', () => {
            if (outputFilename !== '' && outputFilename !== '--') {
                // Carica i commenti associati al codice cliente prima di mostrare il modal
                loadComments(codiceCliente).then(() => {
                    // Mostra il modal per inserire i commenti
                    commentModal.style.display = 'block';
                    document.getElementById('commentoInterno').focus();
                });
            }
        });

        // Handle modal submission (Commenti)
        submitComments.addEventListener('click', () => {
            const commentoInterno = document.getElementById('commentoInterno').value.trim();
            const commentoTrasportatore = document.getElementById('commentoTrasportatore').value.trim();

            commentModal.style.display = 'none';

            processAndGenerate(workbook, listinoWorkbook, commentoInterno, commentoTrasportatore, outputFilename);

            // Salva i commenti associati al codice cliente
            saveComments(codiceCliente, commentoInterno, commentoTrasportatore);
        });

        // Handle modal closing by clicking outside
        window.onclick = function(event) {
            if (event.target == commentModal) {
                commentModal.style.display = 'none';
            }
            if (event.target == editModal) {
                editModal.style.display = 'none';
            }
            if (event.target == codiceClienteModal) {
                codiceClienteModal.style.display = 'none';
            }
            if (event.target == canvassModal) {
                canvassModal.style.display = 'none';
            }
            if (event.target == canvassUploadModal) {
                canvassUploadModal.style.display = 'none';
            }
        }

        // Handle Pulsante Importa Ordini
        importaOrdiniButton.addEventListener('click', () => {
            window.open('https://raccolta-ordini-newgrieco.ditechonline.it/importaOrdini', '_blank');
        });

        // Handle Pulsante Scarica Log
        scaricaLogButton.addEventListener('click', () => {
            if (conversionLog.length === 0) {
                alert('Non ci sono dati nel log da scaricare.');
                return;
            }
            const logContent = conversionLog.join('\n');
            const blob = new Blob([logContent], {type: "text/plain;charset=utf-8"});
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `conversion_log.txt`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        });

        function displayPreview(data) {
            let filteredData = [];

            if (data.length === 0) {
                previewTable.innerHTML = '<tr><td>Nessun dato da visualizzare.</td></tr>';
                return;
            }

            // Limita l'anteprima a 20 righe
            const maxPreviewRows = 20;
            filteredData = data.slice(0, maxPreviewRows);

            // Costruisci la tabella di anteprima
            const tbody = document.createElement('tbody');

            // Aggiungi intestazioni all'anteprima
            const headers = data[0].map((cell, index) => `Colonna ${index + 1}`);
            const headerRow = document.createElement('tr');
            headers.forEach((header, index) => {
                const th = document.createElement('th');
                th.textContent = header;
                th.setAttribute('data-col-index', index);
                headerRow.appendChild(th);
            });
            tbody.appendChild(headerRow);

            // Aggiungi le righe filtrate
            filteredData.forEach((row, rowIndex) => {
                const tr = document.createElement('tr');
                tr.setAttribute('data-row-index', rowIndex);
                tr.classList.add('data-row');
                row.forEach(cell => {
                    const td = document.createElement('td');
                    td.textContent = cell;
                    tr.appendChild(td);
                });
                tbody.appendChild(tr);
            });

            previewTable.innerHTML = '';
            previewTable.appendChild(tbody);

            // Gestisci la selezione delle colonne e riga
            handleSelection();

            // Evidenzia le colonne e la riga selezionate con i valori predefiniti
            highlightSelectedColumnsAndRow();
        }

        // Funzione per elaborare e generare il file di output
        function processAndGenerate(workbook, listinoWorkbook, commentoInterno, commentoTrasportatore, outputFilename) {
            const firstSheetName = workbook.SheetNames[0];
            const worksheet = workbook.Sheets[firstSheetName];
            const jsonData = XLSX.utils.sheet_to_json(worksheet, {header:1, defval: ''});

            if (jsonData.length === 0 || jsonData[0].length < Math.max(colonnaCodice, colonnaQuantita)) {
                alert('Il file di input non ha abbastanza colonne.');
                return;
            }

            const outputData = [];
            outputData.push(["articolo", "quantità", "commento interno ordine", "commento trasportatore ordine"]);

            let totalInputQuantity = 0;
            let totalOutputQuantity = 0;

            // Prepara le mappe
            let eanToCodiceMap = new Map();
            let pezziPerCartoneMap = new Map();

            // Controlla se l'utente vuole utilizzare il Canvass per Codice o Quantità
            if (useCanvassForCodiceFlag || useCanvassForQuantitaFlag) {
                if (listinoWorkbook) {
                    // Utilizza i dati caricati dall'utente
                    const listinoSheetName = listinoWorkbook.SheetNames[0];
                    const listinoWorksheet = listinoWorkbook.Sheets[listinoSheetName];
                    const listinoData = XLSX.utils.sheet_to_json(listinoWorksheet, {header:1, defval: ''});

                    for (let i = 1; i < listinoData.length; i++) {
                        const row = listinoData[i];
                        const codiceListino = row[0]; // Colonna 1
                        const eanListino = row[9];    // Colonna 10 (indice 9)
                        const pezziPerCartone = row[2]; // Colonna 3

                        if (useCanvassForCodiceFlag && eanListino && codiceListino) {
                            eanToCodiceMap.set(String(eanListino).trim(), String(codiceListino).trim());
                        }
                        if (useCanvassForQuantitaFlag && codiceListino && pezziPerCartone) {
                            pezziPerCartoneMap.set(String(codiceListino).trim(), Number(pezziPerCartone));
                        }
                    }
                } else if (useDatabaseCanvass && canvassData && canvassData.length > 0) {
                    // Utilizza i dati del Canvass dal database
                    for (let item of canvassData) {
                        const codiceCanvass = item.Cod;
                        const eanCanvass = item.Ean;
                        const pezziPerCartone = item['Pz.um'] || item['PzCartone'] || item['PzCart']; // Adatta al nome della colonna

                        if (useCanvassForCodiceFlag && eanCanvass && codiceCanvass) {
                            eanToCodiceMap.set(String(eanCanvass).trim(), String(codiceCanvass).trim());
                        }
                        if (useCanvassForQuantitaFlag && codiceCanvass && pezziPerCartone) {
                            pezziPerCartoneMap.set(String(codiceCanvass).trim(), Number(pezziPerCartone));
                        }
                    }
                }
            }

            for (let i = startingRow - 1; i < jsonData.length; i++) {
                const row = jsonData[i];
                let codice = row[colonnaCodice - 1];
                let quantita = row[colonnaQuantita - 1];

                if (codice == null || quantita == null) continue;

                // Estrai la parte numerica della quantità
                quantita = String(quantita).replace(/[^0-9]/g, '');
                if (quantita === "") continue;

                // Converti EAN in Codice se necessario
                if (useCanvassForCodiceFlag && eanToCodiceMap.size > 0) {
                    const codiceConvertito = eanToCodiceMap.get(String(codice).trim());
                    if (codiceConvertito) {
                        codice = codiceConvertito;
                    } else {
                        continue; // Se non trova l'associazione, salta la riga
                    }
                }

                totalInputQuantity += Number(quantita);

                // Se l'utente ha indicato che le quantità sono in pezzi
                if (quantitaInPezzi) {
                    let pezziPerCartone = null;

                    // Se l'utente ha selezionato una colonna per i pezzi per cartone
                    if (colonnaPezziPerCartone !== null) {
                        pezziPerCartone = row[colonnaPezziPerCartone - 1];
                        if (pezziPerCartone == null || pezziPerCartone === "") {
                            alert(`Pezzi per cartone non specificato per il prodotto ${codice} alla riga ${i + 1}.`);
                            continue;
                        }
                    } else if (useCanvassForQuantitaFlag && pezziPerCartoneMap.size > 0) {
                        // Cerca il valore nei dati del Canvass
                        pezziPerCartone = pezziPerCartoneMap.get(String(codice).trim());
                        if (!pezziPerCartone) {
                            alert(`Pezzi per cartone non trovati per il prodotto ${codice}.`);
                            continue;
                        }
                    } else {
                        alert(`Non è possibile calcolare la quantità per cartone per il prodotto ${codice}.`);
                        continue;
                    }

                    // Calcola il numero di cartoni
                    const numeroCartoni = Math.ceil(Number(quantita) / Number(pezziPerCartone));
                    quantita = numeroCartoni;
                }

                // Aggiungi la prima riga con i commenti
                if (outputData.length === 1) {
                    outputData.push([
                        codice,
                        quantita,
                        commentoInterno,
                        commentoTrasportatore
                    ]);
                } else {
                    outputData.push([
                        codice,
                        quantita,
                        "",
                        ""
                    ]);
                }
                totalOutputQuantity += Number(quantita);
            }

            if (outputData.length === 1) {
                alert('Nessuna riga valida trovata nel file di input.');
                return;
            }

            const newWorkbook = XLSX.utils.book_new();
            const newWorksheet = XLSX.utils.aoa_to_sheet(outputData);
            XLSX.utils.book_append_sheet(newWorkbook, newWorksheet, "Output");

            const wbout = XLSX.write(newWorkbook, {bookType:'xlsx', type:'binary'});

            function s2ab(s) {
                const buf = new ArrayBuffer(s.length);
                const view = new Uint8Array(buf);
                for (let i=0; i<s.length; i++) view[i] = s.charCodeAt(i) & 0xFF;
                return buf;
            }

            const blob = new Blob([s2ab(wbout)], {type: "application/octet-stream"});
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `${outputFilename}.xlsx`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);

            // Log dell'operazione
            const now = new Date();
            const dateStr = now.getDate().toString().padStart(2, '0') + '.' +
                            (now.getMonth() + 1).toString().padStart(2, '0') + '.' +
                            now.getFullYear() + ' ' +
                            now.getHours().toString().padStart(2, '0') + '.' +
                            now.getMinutes().toString().padStart(2, '0');
            const logEntry = `${dateStr} - ${outputFilename} - Somma Quantità Input: ${totalInputQuantity} - Somma Quantità Output: ${totalOutputQuantity}`;
            conversionLog.push(logEntry);

            // Reset della pagina dopo tutte le operazioni
            window.location.reload();
        }

        // Funzione per salvare i commenti associati al codice cliente
        function saveComments(codiceCliente, commentoInterno, commentoTrasportatore) {
            const commentsData = {
                "codiceCliente": codiceCliente,
                "commentoInterno": commentoInterno,
                "commentoTrasportatore": commentoTrasportatore
            };

            const blob = new Blob([JSON.stringify(commentsData, null, 2)], { type: "application/json" });
            const formData = new FormData();
            formData.append('file', blob, `${codiceCliente}.json`);
            formData.append('filename', `${codiceCliente}.json`);
            formData.append('type', 'comments'); // Aggiungi il tipo di upload

            fetch('upload_json.php', { // Puntiamo a upload_json.php
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(result => {
                if (result.trim() === "success") {
                    console.log('Commenti salvati con successo.');
                } else {
                    console.error('Errore nel salvataggio dei commenti:', result);
                }
            })
            .catch(error => {
                console.error('Errore durante la richiesta di salvataggio:', error);
            });
        }

        // Funzione per caricare i commenti associati al codice cliente
        async function loadComments(codiceCliente) {
            if (!codiceCliente) return;

            const url = `AppData/comments/${codiceCliente}.json`;

            try {
                const response = await fetch(url);
                if (!response.ok) {
                    throw new Error('File dei commenti non trovato.');
                }
                const data = await response.json();
                document.getElementById('commentoInterno').value = data.commentoInterno || '';
                document.getElementById('commentoTrasportatore').value = data.commentoTrasportatore || '';
                console.log('Commenti caricati:', data);
            } catch (error) {
                console.warn('Nessun commento trovato per questo codice cliente. Campi vuoti.', error);
                document.getElementById('commentoInterno').value = '';
                document.getElementById('commentoTrasportatore').value = 'Per il controllo/conteggio colli allo scarico è TASSATIVA la prenotazione telefonica almeno 24 ore prima per consentire la presenza del personale necessario';
            }
        }

        // Handle Reset Button click
        resetButton.addEventListener('click', () => {
            window.location.reload();
        });

        // Handle Gestione Canvass/Quantità Button click
        manageCanvassButton.addEventListener('click', () => {
            if (canvassData && canvassData.length > 0) {
                // Mostra il modal per scegliere tra database o upload
                canvassModal.style.display = 'block';
            } else {
                // Se non ci sono dati nel database, apri direttamente il modal per l'upload
                canvassUploadModal.style.display = 'block';
            }
        });

        // Gestisci la scelta dell'utente nel modal
        useDbCanvassButton.addEventListener('click', () => {
            canvassModal.style.display = 'none';
            alert('Utilizzeremo i dati del Canvass dal database per la conversione.');
            // Imposta il flag per utilizzare il canvass dal database
            useDatabaseCanvass = true;
            listinoWorkbook = null; // Assicuriamoci che non sia impostato
            useCanvassForCodiceFlag = useCanvassForCodice.checked;
            useCanvassForQuantitaFlag = useCanvassForQuantita.checked;
        });

        uploadCanvassButton.addEventListener('click', () => {
            canvassModal.style.display = 'none';
            canvassUploadModal.style.display = 'block';
        });

        // Handle Canvass Upload Modal submission
        submitCanvass.addEventListener('click', () => {
            const files = canvassInput.files;
            if (files.length === 0) {
                alert('Per favore, carica il file del Canvass in Vigore.');
                return;
            }
            const file = files[0];
            const reader = new FileReader();

            reader.onload = function(event) {
                const data = event.target.result;
                listinoWorkbook = XLSX.read(data, {type: 'binary'});
                canvassUploadModal.style.display = 'none';
                alert('Canvass caricato con successo.');
                useDatabaseCanvass = false; // Usiamo il canvass caricato dall'utente
                useCanvassForCodiceFlag = useCanvassForCodice.checked;
                useCanvassForQuantitaFlag = useCanvassForQuantita.checked;
            };

            reader.readAsBinaryString(file);
        });

        // Funzione per gestire la selezione delle colonne e riga
        function handleSelection() {
            // Pulsanti di selezione
            selectCodiceButton.addEventListener('click', () => {
                selectionMode = 'Codice';
                updateSelectionButtons();
            });

            selectQuantitaButton.addEventListener('click', () => {
                selectionMode = 'Quantita';
                updateSelectionButtons();
            });

            selectRowButton.addEventListener('click', () => {
                selectionMode = 'Row';
                updateSelectionButtons();
            });

            // Evento per la checkbox
            pezziPerCartoneCheckbox.addEventListener('change', () => {
                quantitaInPezzi = pezziPerCartoneCheckbox.checked;
                if (quantitaInPezzi) {
                    // Mostra il pulsante per selezionare la colonna Pezzi per Cartone
                    if (!selectPezziPerCartoneButton) {
                        selectPezziPerCartoneButton = document.createElement('button');
                        selectPezziPerCartoneButton.id = 'selectPezziPerCartoneButton';
                        selectPezziPerCartoneButton.textContent = 'Seleziona Pz per Cartone';
                        selectPezziPerCartoneButton.style.padding = '10px 15px';
                        selectPezziPerCartoneButton.style.fontSize = '16px';
                        selectPezziPerCartoneButton.style.cursor = 'pointer';
                        selectPezziPerCartoneButton.style.backgroundColor = '#6c757d';
                        selectPezziPerCartoneButton.style.color = 'white';
                        selectPezziPerCartoneButton.style.border = 'none';
                        selectPezziPerCartoneButton.style.borderRadius = '5px';
                        selectPezziPerCartoneButton.addEventListener('click', () => {
                            selectionMode = 'PezziPerCartone';
                            updateSelectionButtons();
                        });
                        selectionButtons.appendChild(selectPezziPerCartoneButton);
                    }
                } else {
                    // Nascondi il pulsante e resetta la selezione
                    if (selectPezziPerCartoneButton) {
                        selectionButtons.removeChild(selectPezziPerCartoneButton);
                        selectPezziPerCartoneButton = null;
                        colonnaPezziPerCartone = null;
                    }
                }
                highlightSelectedColumnsAndRow();
            });

            // Eventi sulla tabella di anteprima
            previewTable.addEventListener('click', (e) => {
                const target = e.target;
                if (target.tagName === 'TH' && (selectionMode === 'Codice' || selectionMode === 'Quantita' || selectionMode === 'PezziPerCartone')) {
                    const colIndex = parseInt(target.getAttribute('data-col-index')) + 1;
                    if (selectionMode === 'Codice') {
                        colonnaCodice = colIndex;
                    } else if (selectionMode === 'Quantita') {
                        colonnaQuantita = colIndex;
                    } else if (selectionMode === 'PezziPerCartone') {
                        colonnaPezziPerCartone = colIndex;
                    }
                    highlightSelectedColumnsAndRow();
                }
                if (target.tagName === 'TD' && selectionMode === 'Row') {
                    const rowIndex = parseInt(target.parentElement.getAttribute('data-row-index')) + 1;
                    startingRow = rowIndex;
                    highlightSelectedColumnsAndRow();
                }
            });

            // Imposta il pulsante predefinito
            selectionMode = 'Codice';
            updateSelectionButtons();
            highlightSelectedColumnsAndRow();
        }

        let selectPezziPerCartoneButton = null;
        const selectionButtons = document.getElementById('selectionButtons');

        function updateSelectionButtons() {
            selectCodiceButton.classList.toggle('active', selectionMode === 'Codice');
            selectQuantitaButton.classList.toggle('active', selectionMode === 'Quantita');
            selectRowButton.classList.toggle('active', selectionMode === 'Row');
            if (selectPezziPerCartoneButton) {
                selectPezziPerCartoneButton.classList.toggle('active', selectionMode === 'PezziPerCartone');
            }
        }

        function highlightSelectedColumnsAndRow() {
            const headerCells = previewTable.querySelectorAll('th');
            const dataRows = previewTable.querySelectorAll('tr.data-row');

            headerCells.forEach((th, index) => {
                th.classList.remove('codiceColHeader', 'quantitaColHeader', 'pezziPerCartoneColHeader');
                if (index + 1 === colonnaCodice) {
                    th.classList.add('codiceColHeader');
                }
                if (index + 1 === colonnaQuantita) {
                    th.classList.add('quantitaColHeader');
                }
                if (colonnaPezziPerCartone !== null && index + 1 === colonnaPezziPerCartone) {
                    th.classList.add('pezziPerCartoneColHeader');
                }
            });

            dataRows.forEach((tr, index) => {
                tr.classList.remove('selectedRow');
                if (index + 1 === startingRow) {
                    tr.classList.add('selectedRow');
                }
                const cells = tr.querySelectorAll('td');
                cells.forEach((td, cellIndex) => {
                    td.classList.remove('codiceColCell', 'quantitaColCell', 'pezziPerCartoneColCell');
                    if (cellIndex + 1 === colonnaCodice) {
                        td.classList.add('codiceColCell');
                    }
                    if (cellIndex + 1 === colonnaQuantita) {
                        td.classList.add('quantitaColCell');
                    }
                    if (colonnaPezziPerCartone !== null && cellIndex + 1 === colonnaPezziPerCartone) {
                        td.classList.add('pezziPerCartoneColCell');
                    }
                });
            });
        }
    </script>
</body>
</html>
