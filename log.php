<?php require_once __DIR__ . '/auth_check.php'; ?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visualizza Log</title>
    <link rel="stylesheet" href="styles.css"> <!-- Collegamento al CSS esterno -->
</head>
<body>
    <header class="header">
        <h1>Visualizza Log</h1>
    </header>

    <div class="container">
        <!-- Sezione di Filtro per Data -->
        <div class="filter-section">
            <label for="startDate">Filtra dal momento (aaaa-mm-gg hh:mm):</label>
            <input type="datetime-local" id="startDate">
            <button id="filterButton">Filtra Log</button>
        </div>
        
        <!-- Sezione di Ricerca per Keyword -->
        <div class="search-section">
            <label for="searchKeyword">Cerca Keyword:</label>
            <input type="text" id="searchKeyword" placeholder="Inserisci keyword">
        </div>

        <!-- Sezione per Visualizzare i Log -->
        <div id="logContent" class="log-content"></div>

        <!-- Controlli di Paginazione -->
        <div class="pagination">
            <button id="prevPage">Precedente</button>
            <span id="currentPage">1</span>
            <button id="nextPage">Successivo</button>
        </div>

        <!-- Pulsante per il Download del Log Filtrato -->
        <button id="downloadButton">Scarica Log Filtrato</button>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Elementi del DOM
            const startDateInput = document.getElementById('startDate');
            const filterButton = document.getElementById('filterButton');
            const logContentDiv = document.getElementById('logContent');
            const searchKeywordInput = document.getElementById('searchKeyword');
            const prevPageButton = document.getElementById('prevPage');
            const nextPageButton = document.getElementById('nextPage');
            const currentPageSpan = document.getElementById('currentPage');
            const downloadButton = document.getElementById('downloadButton');

            // Variabili di stato
            let filteredLog = [];
            let currentPage = 1;
            const rowsPerPage = 1000; // Numero di righe per pagina

            // Imposta la data e ora di default a 10 minuti prima dell'ora attuale
            const now = new Date();
            now.setMinutes(now.getMinutes() - 10);
            startDateInput.value = now.toISOString().slice(0, 16);
            console.log("Data di inizio predefinita:", startDateInput.value);

            filterButton.addEventListener('click', async () => {
                currentPage = 1; // Reset alla prima pagina
                currentPageSpan.textContent = currentPage;
                const startDateStr = startDateInput.value;
                const searchKeyword = searchKeywordInput.value.trim().toLowerCase();

                if (!startDateStr) {
                    alert("Inserisci una data di inizio per il filtro.");
                    return;
                }

                const startDate = new Date(startDateStr);
                console.log("Data di inizio:", startDate);

                try {
                    // Costruisci il nome del file di log basato sulla data di startDate
                    const logFileName = `log_${startDate.getFullYear()}-${String(startDate.getMonth() + 1).padStart(2, '0')}-${String(startDate.getDate()).padStart(2, '0')}.txt`;
                    console.log("Nome del file di log:", logFileName);

                    const response = await fetch(`/AppData/db/logs/${logFileName}`);
                    
                    if (!response.ok) {
                        throw new Error("File di log non trovato.");
                    }
                    
                    const logText = await response.text();
                    const logLines = logText.split('\n');

                    // Filtra le righe del log dal più recente al meno recente
                    let tempFilteredLog = logLines.filter(line => {
                        const match = line.match(/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\]/);
                        if (!match) return false;

                        const logDate = new Date(match[1]);
                        return logDate >= startDate;
                    }).reverse(); // Inverti l'ordine per avere il più recente in cima

                    // Se una keyword è inserita, filtra ulteriormente
                    if (searchKeyword) {
                        tempFilteredLog = tempFilteredLog.filter(line => line.toLowerCase().includes(searchKeyword));
                    }

                    filteredLog = tempFilteredLog;
                    displayPage(currentPage);
                } catch (error) {
                    console.error("Errore durante la lettura del log:", error);
                    logContentDiv.innerHTML = '<p>Errore durante la lettura del file di log.</p>';
                }
            });

            prevPageButton.addEventListener('click', () => {
                if (currentPage > 1) {
                    currentPage--;
                    displayPage(currentPage);
                }
            });

            nextPageButton.addEventListener('click', () => {
                const totalPages = Math.ceil(filteredLog.length / rowsPerPage);
                if (currentPage < totalPages) {
                    currentPage++;
                    displayPage(currentPage);
                }
            });

            // Listener per il pulsante di download
            downloadButton.addEventListener('click', () => {
                const logToDownload = filteredLog.join('\n');
                const blob = new Blob([logToDownload], { type: 'text/plain' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'log_filtrato.txt';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(url);
            });

            function displayPage(page) {
                const start = (page - 1) * rowsPerPage;
                const end = start + rowsPerPage;
                const pageRows = filteredLog.slice(start, end);

                // Visualizza le righe filtrate nella pagina corrente
                logContentDiv.innerHTML = '';
                if (pageRows.length > 0) {
                    pageRows.forEach(line => {
                        const p = document.createElement('p');
                        p.textContent = line;

                        // Aggiungi color coding basato sul contenuto del messaggio
                        if (line.includes('ERROR')) {
                            p.style.color = 'red';
                        } else if (line.includes('WARN')) {
                            p.style.color = 'orange';
                        } else if (line.includes('INFO')) {
                            p.style.color = 'green';
                        }

                        logContentDiv.appendChild(p);
                    });
                } else {
                    logContentDiv.textContent = 'Nessun evento trovato dopo la data specificata o con la keyword inserita.';
                }

                // Aggiorna il numero di pagina
                currentPageSpan.textContent = page;
            }
        });
    </script>
</body>
</html>
