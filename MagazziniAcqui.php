<?php require_once __DIR__ . '/auth_check.php'; ?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Magazzini Acqui</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background-color: #f4f4f4;
        }
        h1 {
            text-align: center;
        }
        #controls {
            margin-bottom: 20px;
        }
        #controls label {
            display: inline-block;
            width: 250px;
            text-align: right;
            margin-right: 10px;
        }
        #controls input {
            margin-bottom: 10px;
        }
        #preview {
            display: flex;
            justify-content: space-between;
        }
        #originalData, #modifiedData {
            width: 48%;
            overflow-x: auto;
            background-color: white;
            padding: 10px;
            border-radius: 5px;
        }
        table {
            border-collapse: collapse;
            width: 100%;
            font-size: 12px;
        }
        th, td {
            border: 1px solid #999;
            padding: 5px;
            text-align: left;
        }
        input[type="text"], input[type="number"] {
            width: 50px;
            text-align: center;
        }
        #confirmButton {
            margin-top: 20px;
        }
        /* Colori per evidenziare le colonne */
        .highlight-ean {
            background-color: #FFCCCC;
        }
        .highlight-pezzi {
            background-color: #CCFFCC;
        }
        .highlight-unita {
            background-color: #CCCCFF;
        }
        .highlight-row {
            background-color: #FFFF99;
        }
    </style>
    <!-- Include SheetJS library -->
    <script src="https://cdn.jsdelivr.net/npm/xlsx/dist/xlsx.full.min.js"></script>
</head>
<body>

    <h1>Magazzini Acqui</h1>

    <div id="controls">
        <label for="fileInput">Seleziona un file Excel o CSV:</label>
        <input type="file" id="fileInput" accept=".xlsx,.xls,.csv">
        <br><br>
        <label>Riga di partenza (default 2):</label>
        <input type="number" id="startRow" value="2" min="1">
        <br><br>
        <label>Colonna EAN (default A):</label>
        <input type="text" id="eanCol" value="A">
        <br><br>
        <label>Colonna Pezzi Ordinati (default F):</label>
        <input type="text" id="pezziCol" value="F">
        <br><br>
        <label>Colonna Unità di Vendita (default D):</label>
        <input type="text" id="unitaCol" value="D">
        <br><br>
        <button id="previewButton">Anteprima</button>
        <button id="confirmButton" disabled>Conferma e Scarica</button>
    </div>

    <div id="preview">
        <div id="originalData">
            <h2>Anteprima Originale</h2>
            <table id="originalTable">
            </table>
        </div>
        <div id="modifiedData">
            <h2>Anteprima Modificata</h2>
            <table id="modifiedTable">
            </table>
        </div>
    </div>

    <script>
        function letterToColumn(letter) {
            let column = 0, length = letter.length;
            for (let i = 0; i < length; i++) {
                column += (letter.charCodeAt(i) - 64) * Math.pow(26, length - i - 1);
            }
            return column - 1;
        }

        function columnToLetter(column) {
            let temp, letter = '';
            while (column >= 0) {
                temp = column % 26;
                letter = String.fromCharCode(temp + 65) + letter;
                column = (Math.floor(column / 26)) - 1;
            }
            return letter;
        }

        document.getElementById('previewButton').addEventListener('click', function() {
            let fileInput = document.getElementById('fileInput');
            let file = fileInput.files[0];
            if (!file) {
                alert('Per favore seleziona un file.');
                return;
            }

            let startRow = parseInt(document.getElementById('startRow').value, 10);
            if (isNaN(startRow) || startRow < 1) {
                alert('La riga di partenza non è valida.');
                return;
            }

            let eanColLetter = document.getElementById('eanCol').value.toUpperCase().trim();
            let pezziColLetter = document.getElementById('pezziCol').value.toUpperCase().trim();
            let unitaColLetter = document.getElementById('unitaCol').value.toUpperCase().trim();

            let eanColIndex = letterToColumn(eanColLetter);
            let pezziColIndex = letterToColumn(pezziColLetter);
            let unitaColIndex = letterToColumn(unitaColLetter);

            let reader = new FileReader();
            reader.onload = function(e) {
                let data = e.target.result;
                let workbook;
                if (file.name.endsWith('.csv')) {
                    workbook = XLSX.read(data, { type: 'binary', codepage: 65001 });
                } else {
                    workbook = XLSX.read(data, { type: 'binary' });
                }
                let firstSheetName = workbook.SheetNames[0];
                let worksheet = workbook.Sheets[firstSheetName];

                // Convert worksheet to JSON array
                let jsonData = XLSX.utils.sheet_to_json(worksheet, { header: 1, raw: true }); // Modificato raw: true

                // Ora jsonData è un array di array che rappresentano righe e colonne
                // Visualizza i dati originali
                displayTable(jsonData, 'originalTable', startRow, eanColIndex, pezziColIndex, unitaColIndex);

                // Elabora i dati secondo la logica
                let modifiedData = processData(jsonData, startRow, eanColIndex, pezziColIndex, unitaColIndex);

                // Visualizza i dati modificati
                displayModifiedTable(modifiedData, 'modifiedTable');

                // Abilita il pulsante di conferma
                document.getElementById('confirmButton').disabled = false;

                // Salva i dati modificati per il download successivo
                window.modifiedDataToDownload = modifiedData;

            };
            if (file.name.endsWith('.csv')) {
                reader.readAsBinaryString(file);
            } else {
                reader.readAsBinaryString(file);
            }
        });

        function displayTable(data, tableId, highlightRow, eanColIndex, pezziColIndex, unitaColIndex) {
            let table = document.getElementById(tableId);
            table.innerHTML = '';

            // Limita alle prime 10 righe per anteprima
            let previewData = data.slice(0, 10);

            let thead = document.createElement('thead');
            let headerRow = document.createElement('tr');

            // Riga di intestazione: usa le lettere delle colonne
            let numCols = 0;
            for (let i = 0; i < previewData.length; i++) {
                if (previewData[i].length > numCols) {
                    numCols = previewData[i].length;
                }
            }
            let headerCell = document.createElement('th');
            headerCell.textContent = '#';
            headerRow.appendChild(headerCell);
            for (let i = 0; i < numCols; i++) {
                let headerCell = document.createElement('th');
                headerCell.textContent = columnToLetter(i);
                headerRow.appendChild(headerCell);
            }
            thead.appendChild(headerRow);
            table.appendChild(thead);

            let tbody = document.createElement('tbody');

            for (let i = 0; i < previewData.length; i++) {
                let row = document.createElement('tr');
                if (highlightRow && (i + 1) === highlightRow) {
                    row.classList.add('highlight-row');
                }
                let rowIndexCell = document.createElement('td');
                rowIndexCell.textContent = i + 1;
                row.appendChild(rowIndexCell);
                for (let j = 0; j < numCols; j++) {
                    let cell = document.createElement('td');
                    cell.textContent = previewData[i][j];
                    if (j === eanColIndex) {
                        cell.classList.add('highlight-ean');
                    }
                    if (j === pezziColIndex) {
                        cell.classList.add('highlight-pezzi');
                    }
                    if (j === unitaColIndex) {
                        cell.classList.add('highlight-unita');
                    }
                    row.appendChild(cell);
                }
                tbody.appendChild(row);
            }
            table.appendChild(tbody);
        }

        function processData(data, startRow, eanColIndex, pezziColIndex, unitaColIndex) {
            // Crea un nuovo array per i dati modificati
            let modifiedData = [];

            // Per le righe a partire da 'startRow - 1' (indice zero-based)
            for (let i = startRow - 1; i < data.length; i++) {
                let row = data[i] || [];
                let newRow = [];

                // Colonna A: contenuto della colonna B originale (indice 1)
                newRow[0] = row[1];

                // Colonna B: divisione di 'Pezzi Ordinati' per 'Unità di Vendita'
                let pezzi = parseFloat(row[pezziColIndex]) || 0;
                let unita = parseFloat(row[unitaColIndex]) || 1;
                newRow[1] = (pezzi / unita).toFixed(2); // Formattazione a 2 decimali

                // Colonna C: contenuto della colonna C originale (indice 2)
                newRow[2] = row[2];

                // Colonne D, E, F: rimangono le stesse (indici 3, 4, 5)
                newRow[3] = row[3];
                newRow[4] = row[4];
                newRow[5] = row[5];

                // Colonne G, H, I: vuote
                newRow[6] = '';
                newRow[7] = '';
                newRow[8] = '';

                // Colonna J: contenuto della colonna EAN originale (indice eanColIndex) come stringa
                newRow[9] = String(row[eanColIndex]); // Rimosso l'apostrofo e la formula

                modifiedData.push(newRow);
            }

            return modifiedData;
        }

        function displayModifiedTable(data, tableId) {
            let table = document.getElementById(tableId);
            table.innerHTML = '';

            // Limita alle prime 10 righe per anteprima
            let previewData = data.slice(0, 10);

            let thead = document.createElement('thead');
            let headerRow = document.createElement('tr');

            // Riga di intestazione: usa le lettere delle colonne
            let numCols = 10; // Colonne A a J
            let headerCell = document.createElement('th');
            headerCell.textContent = '#';
            headerRow.appendChild(headerCell);
            for (let i = 0; i < numCols; i++) {
                let headerCell = document.createElement('th');
                headerCell.textContent = columnToLetter(i);
                headerRow.appendChild(headerCell);
            }
            thead.appendChild(headerRow);
            table.appendChild(thead);

            let tbody = document.createElement('tbody');

            for (let i = 0; i < previewData.length; i++) {
                let row = document.createElement('tr');
                let rowIndexCell = document.createElement('td');
                rowIndexCell.textContent = i + 1;
                row.appendChild(rowIndexCell);
                for (let j = 0; j < numCols; j++) {
                    let cell = document.createElement('td');
                    cell.textContent = previewData[i][j];
                    // Evidenzia le colonne modificate
                    if (j === 0) { // Colonna A (da colonna B originale)
                        cell.classList.add('highlight-pezzi');
                    }
                    if (j === 1) { // Colonna B (calcolata)
                        cell.classList.add('highlight-unita');
                    }
                    if (j === 9) { // Colonna J (da colonna EAN originale)
                        cell.classList.add('highlight-ean');
                        // Nessuna aggiunta di virgolette
                    }
                    row.appendChild(cell);
                }
                tbody.appendChild(row);
            }
            table.appendChild(tbody);
        }

        document.getElementById('confirmButton').addEventListener('click', function() {
            let modifiedData = window.modifiedDataToDownload;
            if (!modifiedData) {
                alert('Nessun dato da scaricare.');
                return;
            }

            // Crea un nuovo workbook e worksheet
            let newWorkbook = XLSX.utils.book_new();
            let newWorksheet = XLSX.utils.aoa_to_sheet(modifiedData);

            // Imposta il formato della colonna J (EAN) come testo
            for (let i = 0; i < modifiedData.length; i++) {
                let cellAddress = XLSX.utils.encode_cell({ c: 9, r: i + 1 }); // Colonna J, riga i+2 (header è riga 1)
                if (!newWorksheet[cellAddress]) continue;
                newWorksheet[cellAddress].t = 's'; // Imposta il tipo di cella a stringa
            }

            XLSX.utils.book_append_sheet(newWorkbook, newWorksheet, 'Foglio1');

            // Genera un nuovo nome file
            let fileInput = document.getElementById('fileInput');
            let file = fileInput.files[0];
            let fileName = file.name;
            let newFileName;
            if (fileName.endsWith('.xlsx')) {
                newFileName = fileName.replace('.xlsx', '_modificato.xlsx');
            } else if (fileName.endsWith('.xls')) {
                newFileName = fileName.replace('.xls', '_modificato.xls');
            } else if (fileName.endsWith('.csv')) {
                newFileName = fileName.replace('.csv', '_modificato.csv');
            } else {
                newFileName = fileName + '_modificato.xlsx';
            }

            // Scrive il workbook e innesca il download
            XLSX.writeFile(newWorkbook, newFileName);
        });
    </script>

</body>
</html>
