<?php require_once __DIR__ . '/auth_check.php'; ?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CSV/XLSX Converter</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/tabulator/5.5.2/css/tabulator.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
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
            background-color: var(--background-color);
            color: var(--primary-color);
            text-align: center;
        }
        .container {
            max-width: 800px;
            margin: 40px auto;
            padding: 30px;
            background: var(--card-background);
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        .dropzone {
            border: 2px dashed var(--accent-color);
            border-radius: 10px;
            padding: 40px;
            cursor: pointer;
            margin-bottom: 20px;
        }
        .file-list {
            list-style: none;
            padding: 0;
            max-height: 200px;
            overflow-y: auto;
            text-align: left;
        }
        .file-list li {
            padding: 8px;
            border-bottom: 1px solid #ddd;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        button {
            width: 100%;
            padding: 15px;
            font-size: 18px;
            background-color: var(--accent-color);
            border: none;
            color: white;
            border-radius: 5px;
            cursor: pointer;
        }
        #message {
            margin-top: 20px;
            color: var(--primary-color);
            white-space: pre-wrap;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Convertitore CSV ↔ XLSX</h1>
        <div id="dropArea" class="dropzone">
            Trascina qui il tuo file CSV o XLSX o clicca per selezionare
            <input type="file" id="fileInput" accept=".csv,.xls,.xlsx" multiple style="display: none;">
        </div>
        <ul id="fileList" class="file-list"></ul>
        <button id="convertButton">Converti</button>
        <div id="message"></div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const dropArea = document.getElementById('dropArea');
            const fileInput = document.getElementById('fileInput');
            const fileList = document.getElementById('fileList');
            const convertButton = document.getElementById('convertButton');
            const messageDiv = document.getElementById('message');

            let selectedFiles = [];

            dropArea.addEventListener('click', () => fileInput.click());
            fileInput.addEventListener('change', (e) => {
                handleFiles(e.target.files);
                fileInput.value = '';
            });

            dropArea.addEventListener('dragover', (e) => {
                e.preventDefault();
                dropArea.classList.add('highlight');
            });

            dropArea.addEventListener('dragleave', () => {
                dropArea.classList.remove('highlight');
            });

            dropArea.addEventListener('drop', (e) => {
                e.preventDefault();
                dropArea.classList.remove('highlight');
                handleFiles(e.dataTransfer.files);
            });

            function handleFiles(files) {
                for (let file of files) {
                    if (!selectedFiles.some(f => f.name === file.name)) {
                        selectedFiles.push(file);
                    }
                }
                updateFileList();
            }

            function updateFileList() {
                fileList.innerHTML = '';
                selectedFiles.forEach((file, index) => {
                    const li = document.createElement('li');
                    li.textContent = file.name;
                    fileList.appendChild(li);
                });
            }

            convertButton.addEventListener('click', async () => {
                if (selectedFiles.length === 0) {
                    showMessage('Nessun file selezionato.');
                    return;
                }
                try {
                    for (let file of selectedFiles) {
                        if (file.name.endsWith('.csv')) {
                            await convertCsvToXlsx(file);
                        } else if (file.name.endsWith('.xls') || file.name.endsWith('.xlsx')) {
                            await convertXlsxToCsv(file);
                        } else {
                            showMessage(`Formato non supportato: ${file.name}`);
                        }
                    }
                    showMessage('Conversione completata con successo.');
                    selectedFiles = [];
                    updateFileList();
                } catch (error) {
                    showMessage(`Errore durante la conversione: ${error.message}`);
                    console.error(error);
                }
            });

            function showMessage(msg) {
                messageDiv.textContent = msg;
            }

            async function convertCsvToXlsx(file) {
                const text = await file.text();
                let rows = text.split(/\r?\n/).map(row => row.split(';'));

                let headers = rows[0];
                const numericColumns = ['QtaOrdinata', 'TotPezzi', 'PzXCt', 'Prezzo', 'PrezzoNetto', 'ScontoApplicato'];
                let numericIndexes = headers.map((header, index) => numericColumns.includes(header) ? index : -1).filter(index => index !== -1);

                let data = rows.slice(1).map(row => row.map((value, index) => {
                    if (numericIndexes.includes(index)) {
                        return value; 
                    } else if (value.startsWith('="') && value.endsWith('"')) {
                        return value.slice(2, -1);
                    }
                    return value;
                }));

                const worksheet = XLSX.utils.aoa_to_sheet([headers, ...data]);
                const workbook = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(workbook, worksheet, 'Dati Convertiti');
                const wbout = XLSX.write(workbook, { bookType: 'xlsx', type: 'array' });

                downloadFile(wbout, getBaseName(file.name) + '.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            }

            async function convertXlsxToCsv(file) {
                const arrayBuffer = await file.arrayBuffer();
                const workbook = XLSX.read(arrayBuffer, { type: 'array' });
                const sheetName = workbook.SheetNames[0];
                const worksheet = workbook.Sheets[sheetName];

                const jsonData = XLSX.utils.sheet_to_json(worksheet, { defval: '', raw: false });
                const csvRows = [Object.keys(jsonData[0] || {}).join(';')];
                jsonData.forEach(row => {
                    const rowData = Object.values(row).map(value => `"${String(value).replace(/"/g, '""')}"`);
                    csvRows.push(rowData.join(';'));
                });

                downloadFile(csvRows.join('\n'), getBaseName(file.name) + '.csv', 'text/csv');
            }

            function downloadFile(content, filename, mimeType) {
                const blob = new Blob([content], { type: mimeType });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = filename;
                document.body.appendChild(a);
                a.click();
                setTimeout(() => document.body.removeChild(a), 0);
            }

            function getBaseName(filename) {
                return filename.substring(0, filename.lastIndexOf('.')) || filename;
            }
        });
    </script>
</body>
</html>
