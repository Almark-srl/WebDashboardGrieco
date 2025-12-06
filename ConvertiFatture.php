<?php require_once __DIR__ . '/auth_check.php'; ?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Convertitore Fatture New Grieco</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tabulator/5.5.2/css/tabulator.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #34495e;
            --accent-color: #3498db;
            --background-color: #f5f7fa;
            --card-background: #ffffff;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background-color: var(--background-color);
            color: var(--primary-color);
            text-align: center;
        }

        .container {
            max-width: 900px;
            margin: 40px auto;
            padding: 20px;
            background: var(--card-background);
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        .dropzone {
            border: 2px dashed #ccc;
            border-radius: 10px;
            padding: 40px;
            text-align: center;
            color: #999;
            margin-bottom: 20px;
            transition: border-color 0.3s, color 0.3s;
        }

        .dropzone.dragover {
            border-color: var(--primary-color);
            color: var(--primary-color);
        }

        .input-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: var(--secondary-color);
        }

        input[type="number"] {
            width: 100px;
            padding: 8px;
            font-size: 16px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        button {
            padding: 10px 20px;
            font-size: 16px;
            background-color: var(--accent-color);
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        button:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }

        button:disabled {
            background-color: #95a5a6;
            cursor: not-allowed;
        }

        .instructions {
            margin-bottom: 20px;
            color: var(--secondary-color);
        }

        .file-list {
            list-style: none;
            padding: 0;
            margin-bottom: 20px;
            text-align: left;
        }

        .file-list li {
            padding: 5px 0;
            border-bottom: 1px solid #ddd;
        }

        .download-links {
            margin-top: 20px;
        }

        .download-links ul {
            list-style: none;
            padding: 0;
        }

        .download-links li {
            margin-bottom: 10px;
        }

        .progress {
            margin-top: 10px;
            color: var(--accent-color);
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Convertitore Fatture New Grieco</h1>
        <div class="instructions">
            <p>Trascina i tuoi file di testo nell'area sottostante. Puoi specificare la percentuale di contributo trasporto da aggiungere al prezzo di acquisto.</p>
        </div>
        <div id="dropzone" class="dropzone">
            Trascina qui i tuoi file di testo
        </div>
        <ul id="fileList" class="file-list"></ul>
        <div class="input-group">
            <label for="transportPercentage">Percentuale Contributo Trasporto (%):</label>
            <input type="number" id="transportPercentage" value="2.5" step="0.1" min="0">
        </div>
        <button id="convertButton" disabled>Converti in Excel</button>
        <button id="resetButton" disabled>Resetta</button>
        <div id="progress" class="progress"></div>
        <div id="downloadLinks" class="download-links"></div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script>
        const dropzone = document.getElementById('dropzone');
        const convertButton = document.getElementById('convertButton');
        const resetButton = document.getElementById('resetButton');
        const transportInput = document.getElementById('transportPercentage');
        const fileList = document.getElementById('fileList');
        const progressDiv = document.getElementById('progress');
        const downloadLinksDiv = document.getElementById('downloadLinks');
        let filesToProcess = [];

        // Funzione per formattare i numeri con la virgola come separatore decimale
        function formatNumber(num) {
            return num.toFixed(2).replace('.', ',');
        }

        // Recupera il valore della variabile CSS --accent-color
        const accentColor = getComputedStyle(document.documentElement).getPropertyValue('--accent-color').trim();

        // Gestione drag & drop
        dropzone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropzone.classList.add('dragover');
        });

        dropzone.addEventListener('dragenter', (e) => {
            e.preventDefault();
            dropzone.classList.add('dragover');
        });

        dropzone.addEventListener('dragleave', () => {
            dropzone.classList.remove('dragover');
        });

        dropzone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropzone.classList.remove('dragover');
            const droppedFiles = Array.from(e.dataTransfer.files);
            const textFiles = droppedFiles.filter(file => file.type === "text/plain" || file.name.toLowerCase().endsWith('.txt'));
            
            if (textFiles.length === 0) {
                alert('Per favore, carica almeno un file di testo valido.');
                return;
            }

            filesToProcess = textFiles;
            displayFileList(filesToProcess);
            convertButton.disabled = false;
            resetButton.disabled = false;
        });

        // Visualizza la lista dei file caricati
        function displayFileList(files) {
            fileList.innerHTML = '';
            files.forEach((file, index) => {
                const li = document.createElement('li');
                li.textContent = `${index + 1}. ${file.name}`;
                fileList.appendChild(li);
            });
        }

        // Funzione per leggere un file come testo
        function readFileAsText(file) {
            return new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.onload = () => resolve(reader.result);
                reader.onerror = () => reject(reader.error);
                reader.readAsText(file);
            });
        }

        // Gestione del click sul pulsante di conversione
        convertButton.addEventListener('click', async () => {
            if (filesToProcess.length === 0) {
                alert('Nessun file da elaborare.');
                return;
            }

            convertButton.disabled = true;
            resetButton.disabled = true;
            progressDiv.textContent = 'Elaborazione in corso...';
            downloadLinksDiv.innerHTML = '';

            const transportPercentage = parseFloat(transportInput.value) || 0;
            const downloadList = document.createElement('ul');

            for (let i = 0; i < filesToProcess.length; i++) {
                const file = filesToProcess[i];
                try {
                    const content = await readFileAsText(file);
                    const { fileName, wbout } = processFile(content, transportPercentage);
                    
                    // Creazione di un Blob per il file Excel
                    const blob = new Blob([wbout], { type: "application/octet-stream" });

                    // Creazione di un link per il download
                    const url = URL.createObjectURL(blob);
                    const li = document.createElement('li');
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = fileName;
                    a.textContent = `Scarica ${fileName}`;
                    a.style.color = accentColor; // Utilizza il colore recuperato
                    a.style.textDecoration = "none";
                    a.style.cursor = "pointer";

                    li.appendChild(a);
                    downloadList.appendChild(li);

                    // Aggiorna il progresso
                    progressDiv.textContent = `Elaborazione: ${i + 1} di ${filesToProcess.length}`;
                } catch (error) {
                    alert(`Errore nel file "${file.name}": ${error.message}`);
                }
            }

            // Mostra i link per il download
            downloadLinksDiv.appendChild(downloadList);
            progressDiv.textContent = 'Elaborazione completata! Puoi scaricare i tuoi file Excel qui sotto.';

            convertButton.disabled = false;
            resetButton.disabled = false;
        });

        // Gestione del click sul pulsante di reset
        resetButton.addEventListener('click', () => {
            window.location.reload();
        });

        // Parsing dell'intestazione di un singolo file
        function parseHeader(content) {
            let documentNumber = '';
            let documentDate = '';
            const lines = content.split(/\r?\n/);
            for (let line of lines) {
                if (line.startsWith('1')) {
                    documentNumber = line.substring(2, 8).trim();
                    const dateStr = line.substring(8, 14).trim();
                    documentDate = formatDateString(dateStr);
                    break;
                }
            }
            return { documentNumber, documentDate };
        }

        // Funzione per formattare la stringa della data
        function formatDateString(dateStr) {
            // Supponiamo che la data sia in formato DDMMYY
            if (dateStr.length !== 6) return 'DataInvalida';
            const day = dateStr.substring(0, 2);
            const month = dateStr.substring(2, 4);
            const year = dateStr.substring(4, 6);
            return `20${year}-${month}-${day}`; // Formato YYYY-MM-DD
        }

        // Elaborazione di un singolo file
        function processFile(fileContent, transportPercentage) {
            const { documentNumber, documentDate } = parseHeader(fileContent);
            const lines = fileContent.split(/\r?\n/);
            const dataRows = [];

            for (let line of lines) {
                if (line.startsWith('2')) {
                    const codiceEAN = line.substring(1, 14).trim();
                    const descrizione = line.substring(14, 44).trim();
                    const quantitaCartoni = parseFloat(line.substring(45, 55).trim().replace(',', '.')) || 0;
                    const pezziPerCartone = parseFloat(line.substring(56, 66).trim().replace(',', '.')) || 0;
                    const quantitaPezziTotale = parseFloat(line.substring(67, 79).trim().replace(',', '.')) || 0;
                    const prezzoAcquisto = parseFloat(line.substring(80, 92).trim().replace(',', '.')) || 0;
                    const percentualeIVA = parseFloat(line.substring(119, 121).trim().replace(',', '.')) || 0;
                    const sconto1 = parseFloat(line.substring(93, 99).trim().replace(',', '.')) || 0;
                    const sconto2 = parseFloat(line.substring(100, 106).trim().replace(',', '.')) || 0;
                    const codiceInterno = line.substring(121, 134).trim();

                    // Calcoli
                    const trasporto = prezzoAcquisto * (transportPercentage / 100);
                    const prezzoAcquistoConTrasporto = prezzoAcquisto + trasporto;

                    const sconto1Percentuale = sconto1 / 100;
                    const sconto2Percentuale = sconto2 / 100;

                    const prezzoScontato = prezzoAcquistoConTrasporto * (1 - sconto1Percentuale) * (1 - sconto2Percentuale);

                    dataRows.push({
                        "Codice EAN": codiceEAN,
                        "Codice Interno": codiceInterno,
                        "Descrizione": descrizione,
                        "Quantità in ct": formatNumber(quantitaCartoni),
                        "Pz x Ct": formatNumber(pezziPerCartone),
                        "Quantità in pezzi": formatNumber(quantitaPezziTotale),
                        "Prezzo Acquisto": formatNumber(prezzoAcquistoConTrasporto),
                        "Sconto 1": formatNumber(sconto1),
                        "Sconto 2": formatNumber(sconto2),
                        "Iva": formatNumber(percentualeIVA),
                        "Prezzo Scontato": formatNumber(prezzoScontato)
                    });
                }
            }

            if (dataRows.length === 0) {
                throw new Error('Nessuna riga di dati trovata nel file.');
            }

            const worksheet = XLSX.utils.json_to_sheet(dataRows, {header: [
                "Codice EAN",
                "Codice Interno",
                "Descrizione",
                "Quantità in ct",
                "Pz x Ct",
                "Quantità in pezzi",
                "Prezzo Acquisto",
                "Sconto 1",
                "Sconto 2",
                "Iva",
                "Prezzo Scontato"
            ]});

            const workbook = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(workbook, worksheet, "Fattura");

            const fileName = `${documentDate}_Fattura_${documentNumber}.xlsx`;

            const wbout = XLSX.write(workbook, { bookType: 'xlsx', type: 'array' });

            return { fileName, wbout };
        }
    </script>
</body>
</html>
