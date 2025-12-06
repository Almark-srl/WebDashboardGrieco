<?php require_once __DIR__ . '/auth_check.php'; ?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unificatore di File</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background-color: #f4f4f4;
            text-align: center;
        }
        h1 {
            font-size: 36px;
            margin-bottom: 30px;
            color: #333;
        }
        #container {
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            padding: 30px;
            margin: 0 auto;
            max-width: 800px;
            box-sizing: border-box;
        }
        #dropArea {
            border: 2px dashed #007BFF;
            border-radius: 10px;
            padding: 40px;
            text-align: center;
            color: #007BFF;
            transition: background-color 0.3s, border-color 0.3s;
            cursor: pointer;
            margin-bottom: 20px;
            position: relative;
        }
        #dropArea.highlight {
            border-color: #0056b3;
            background-color: #e6f0ff;
            color: #0056b3;
        }
        #fileList {
            list-style: none;
            padding: 0;
            margin-bottom: 20px;
            max-height: 200px;
            overflow-y: auto;
            text-align: left;
        }
        #fileList li {
            padding: 8px;
            border-bottom: 1px solid #ddd;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        #fileList li:last-child {
            border-bottom: none;
        }
        .remove-btn {
            background-color: #dc3545;
            border: none;
            color: #fff;
            padding: 5px 10px;
            border-radius: 5px;
            cursor: pointer;
        }
        .remove-btn:hover {
            background-color: #c82333;
        }
        #unifyButton {
            width: 100%;
            padding: 15px;
            background-color: #28a745;
            border: none;
            color: #fff;
            font-size: 18px;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        #unifyButton:hover {
            background-color: #218838;
        }
        #message {
            margin-top: 20px;
            text-align: center;
            color: #333;
            white-space: pre-wrap;
        }
        /* Pulsante per tornare alla Dashboard */
        #backButton {
            margin-top: 20px;
            padding: 10px 20px;
            background-color: #007BFF;
            border: none;
            color: white;
            font-size: 16px;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        #backButton:hover {
            background-color: #0056b3;
        }
        /* Responsive Design */
        @media (max-width: 600px) {
            #container {
                padding: 20px;
            }
            #dropArea {
                padding: 30px;
            }
            #unifyButton {
                padding: 12px;
                font-size: 16px;
            }
        }
    </style>
</head>
<body>

    <div id="container">
        <h1>Unificatore di PDF / CSV / Excel / Testo</h1>
        <div id="dropArea">
            Trascina qui i tuoi file PDF, CSV, Excel o Testo<br>o clicca per selezionare
            <input type="file" id="fileInput" accept=".pdf,.csv,.xls,.xlsx,.txt" multiple style="display: none;">
        </div>
        <ul id="fileList"></ul>
        <button id="unifyButton">Unifica i file</button>
        <div id="message"></div>
        <button id="backButton" onclick="location.href='index.php'">Torna alla Dashboard</button>
    </div>

    <!-- Includi le librerie necessarie tramite jsDelivr CDN -->
    <script src="https://cdn.jsdelivr.net/npm/pdf-lib@1.17.1/dist/pdf-lib.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/papaparse@5.3.2/papaparse.min.js"></script>

    <!-- Script Principale -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Verifica che PapaParse sia definito
            if (typeof Papa === 'undefined') {
                alert('PapaParse non è stato caricato correttamente. Controlla la connessione internet o il link CDN.');
                console.error('PapaParse non è stato caricato correttamente.');
                return;
            } else {
                console.log('PapaParse caricato correttamente:', Papa);
            }

            // Elementi DOM
            const dropArea = document.getElementById('dropArea');
            const fileInput = document.getElementById('fileInput');
            const fileList = document.getElementById('fileList');
            const unifyButton = document.getElementById('unifyButton');
            const messageDiv = document.getElementById('message');

            // Array per memorizzare i file selezionati
            let selectedFiles = [];

            // Event listeners per Drag & Drop
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                dropArea.addEventListener(eventName, preventDefaults, false);
                document.body.addEventListener(eventName, preventDefaults, false);
            });

            function preventDefaults (e) {
                e.preventDefault();
                e.stopPropagation();
            }

            ['dragenter', 'dragover'].forEach(eventName => {
                dropArea.addEventListener(eventName, () => dropArea.classList.add('highlight'), false);
            });

            ['dragleave', 'drop'].forEach(eventName => {
                dropArea.addEventListener(eventName, () => dropArea.classList.remove('highlight'), false);
            });

            // Handle dropped files
            dropArea.addEventListener('drop', handleDrop, false);

            function handleDrop(e) {
                const dt = e.dataTransfer;
                const files = dt.files;
                handleFiles(files);
            }

            // Handle click to open file dialog
            dropArea.addEventListener('click', () => {
                fileInput.click();
            });

            // Handle file selection via input
            fileInput.addEventListener('change', (e) => {
                const files = e.target.files;
                handleFiles(files);
                fileInput.value = ''; // Reset input
            });

            function handleFiles(files) {
                for (let file of files) {
                    if (validateFile(file)) {
                        selectedFiles.push(file);
                    }
                }
                updateFileList();
            }

            // Validazione dei file
            function validateFile(file) {
                const validExtensions = ['.pdf', '.csv', '.xls', '.xlsx', '.txt'];
                const fileExt = file.name.substring(file.name.lastIndexOf('.')).toLowerCase();
                if (validExtensions.includes(fileExt)) {
                    // Verifica se il file non è già stato aggiunto
                    if (!selectedFiles.some(f => f.name === file.name && f.size === file.size)) {
                        return true;
                    } else {
                        alert(`Il file "${file.name}" è già stato aggiunto.`);
                        return false;
                    }
                } else {
                    alert(`Il file "${file.name}" ha un formato non supportato.`);
                    return false;
                }
            }

            // Aggiorna la lista dei file visualizzati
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

            // Event listener per il pulsante "Unifica i file"
            unifyButton.addEventListener('click', async () => {
                if (selectedFiles.length === 0) {
                    showMessage('Nessun file selezionato per l\'unificazione.');
                    return;
                }

                // Determina il tipo di file in base all'estensione del primo file
                const firstFileExt = getFileExtension(selectedFiles[0].name);

                // Verifica che tutti i file abbiano lo stesso tipo
                const allSameType = selectedFiles.every(file => getFileExtension(file.name) === firstFileExt);

                if (!allSameType) {
                    showMessage('Tutti i file devono avere lo stesso tipo (PDF, CSV, Excel o Testo).');
                    return;
                }

                try {
                    if (firstFileExt === '.pdf') {
                        await combinePDFs(selectedFiles);
                    } else if (firstFileExt === '.csv') {
                        await combineCSVs(selectedFiles);
                    } else if (firstFileExt === '.xls' || firstFileExt === '.xlsx') {
                        await combineExcels(selectedFiles);
                    } else if (firstFileExt === '.txt') {
                        await combineTextFiles(selectedFiles);
                    } else {
                        showMessage('Tipo di file non supportato.');
                    }
                } catch (error) {
                    showMessage(`Errore durante l'unificazione: ${error.message}`);
                    console.error(error);
                }
            });

            // Funzione per ottenere l'estensione del file
            function getFileExtension(filename) {
                return filename.substring(filename.lastIndexOf('.')).toLowerCase();
            }

            // Funzione per mostrare messaggi all'utente
            function showMessage(msg) {
                messageDiv.textContent = msg;
            }

            // Funzione per unire file PDF
            async function combinePDFs(files) {
                showMessage('Unificazione dei file PDF in corso...');
                const mergedPdf = await PDFLib.PDFDocument.create();

                for (let file of files) {
                    const arrayBuffer = await file.arrayBuffer();
                    const pdf = await PDFLib.PDFDocument.load(arrayBuffer);
                    const copiedPages = await mergedPdf.copyPages(pdf, pdf.getPageIndices());
                    copiedPages.forEach(page => mergedPdf.addPage(page));
                }

                const mergedPdfBytes = await mergedPdf.save();

                downloadFile(mergedPdfBytes, getBaseName(files[0].name) + '_unificato.pdf', 'application/pdf');
                showMessage('File PDF unificato scaricato con successo.');
                selectedFiles = [];
                updateFileList();
            }

            // Funzione per unire file CSV
            async function combineCSVs(files) {
                showMessage('Unificazione dei file CSV in corso...');
                let combinedData = [];
                let headers = null;

                for (let file of files) {
                    const text = await file.text();
                    const parsed = Papa.parse(text, {
                        header: true, // Interpreta la prima riga come intestazione
                        skipEmptyLines: true // Ignora le righe vuote
                    });

                    if (!headers) {
                        // Prima iterazione: imposta le intestazioni
                        headers = parsed.meta.fields;
                        combinedData.push(headers);
                    }

                    // Aggiungi solo i dati, escludendo le intestazioni
                    parsed.data.forEach(row => {
                        let rowData = [];
                        headers.forEach(header => {
                            rowData.push(row[header] || ''); // Aggiungi il valore o una stringa vuota
                        });
                        combinedData.push(rowData);
                    });
                }

                // Converti i dati combinati in CSV
                let csvContent = '';
                combinedData.forEach(rowArray => {
                    // Gestisci le virgolette nei dati
                    const row = rowArray.map(item => `"${item.replace(/"/g, '""')}"`).join(';');
                    csvContent += row + '\n';
                });

                // Scarica il file CSV unificato
                downloadFile(csvContent, getBaseName(files[0].name) + '_unificato.csv', 'text/csv');
                showMessage('File CSV unificato scaricato con successo.');
                selectedFiles = [];
                updateFileList();
            }

            // Funzione per unire file Excel
            async function combineExcels(files) {
                showMessage('Unificazione dei file Excel in corso...');
                let combinedSheet = null;

                for (let file of files) {
                    const arrayBuffer = await file.arrayBuffer();
                    const workbook = XLSX.read(arrayBuffer, { type: 'array' });
                    const sheetName = workbook.SheetNames[0];
                    const sheet = workbook.Sheets[sheetName];
                    const data = XLSX.utils.sheet_to_json(sheet, { header: 1, defval: '' });

                    if (!combinedSheet) {
                        // Prima iterazione: imposta il foglio combinato con tutte le righe
                        combinedSheet = data;
                    } else {
                        // Iterazioni successive: aggiungi solo i dati, escludendo le intestazioni
                        combinedSheet = combinedSheet.concat(data.slice(1)); // Salta la prima riga (intestazione)
                    }
                }

                // Crea un nuovo workbook e aggiungi il foglio unificato
                const newWorkbook = XLSX.utils.book_new();
                const newSheet = XLSX.utils.aoa_to_sheet(combinedSheet);
                XLSX.utils.book_append_sheet(newWorkbook, newSheet, 'Unificato');

                // Scrivi il workbook come array buffer
                const wbout = XLSX.write(newWorkbook, { bookType: 'xlsx', type: 'array' });

                // Scarica il file Excel unificato
                downloadFile(wbout, getBaseName(files[0].name) + '_unificato.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                showMessage('File Excel unificato scaricato con successo.');
                selectedFiles = [];
                updateFileList();
            }

            // Funzione per unire file di testo
            async function combineTextFiles(files) {
                showMessage('Unificazione dei file di testo in corso...');
                let combinedText = '';

                for (let file of files) {
                    const text = await file.text();
                    combinedText += text + '\n';
                }

                // Scarica il file di testo unificato
                downloadFile(combinedText, getBaseName(files[0].name) + '_unificato.txt', 'text/plain');
                showMessage('File di testo unificato scaricato con successo.');
                selectedFiles = [];
                updateFileList();
            }

            // Funzione per scaricare il file unificato
            function downloadFile(content, filename, mimeType) {
                let blob;
                if (mimeType === 'application/pdf' || mimeType === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet') {
                    blob = new Blob([content], { type: mimeType });
                } else {
                    blob = new Blob([content], { type: mimeType });
                }
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = filename;
                document.body.appendChild(a);
                a.click();
                setTimeout(() => {
                    document.body.removeChild(a);
                    URL.revokeObjectURL(url);
                }, 0);
            }

            // Funzione per ottenere il nome base del file (senza estensione)
            function getBaseName(filename) {
                return filename.substring(0, filename.lastIndexOf('.')) || filename;
            }
        });
    </script>
</body>
</html>
