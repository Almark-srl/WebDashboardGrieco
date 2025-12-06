<?php require_once __DIR__ . '/auth_check.php'; ?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>NewGriecoDB Viewer</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/tabulator/5.5.2/js/tabulator.min.js"></script>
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
        }

        .header {
            background-color: var(--primary-color);
            color: white;
            padding: 1rem 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .header h1 {
            margin: 0;
            font-size: 1.8rem;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        .controls-panel {
            background-color: var(--card-background);
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            margin-bottom: 20px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .control-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        label {
            font-weight: 600;
            color: var(--secondary-color);
        }

        select, input {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            color: var(--primary-color);
        }

        select:focus, input:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2);
        }

        .button-group {
            display: flex;
            gap: 10px;
            align-items: flex-end;
        }

        button {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-primary {
            background-color: var(--accent-color);
            color: white;
        }

        .btn-secondary {
            background-color: #95a5a6;
            color: white;
        }

        button:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }

        .stats-panel {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-card {
            background-color: var(--card-background);
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .stat-card h3 {
            margin: 0 0 10px 0;
            color: var(--secondary-color);
            font-size: 1.1rem;
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: bold;
            color: var(--accent-color);
        }

        #tableContainer {
            background-color: var(--card-background);
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            overflow: auto;
        }

        .tabulator {
            font-size: 14px;
            border: none;
            border-radius: 4px;
            overflow: hidden;
        }

        .tabulator .tabulator-header {
            background-color: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
        }

        .tabulator .tabulator-header .tabulator-col {
            background-color: transparent;
            border-right: 1px solid #dee2e6;
        }

        .export-options {
            margin-top: 20px;
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }

        .hidden {
            display: none;
        }
    </style>
</head>
<body>
    <header class="header">
        <h1>NewGriecoDB Viewer</h1>
    </header>

    <div class="container">
        <div class="controls-panel">
            <div class="control-group">
                <label for="tableSelect">Seleziona Tabella</label>
                <select id="tableSelect">
                    <option value="">--Seleziona Tabella--</option>
                    <option value="Canvass">Canvass</option>
                    <option value="Clienti">Clienti</option>
                    <option value="Destinatari">Destinatari</option>
                    <option value="Ordini">Ordini</option>
                    <option value="Volantini_prezzi">Volantini_prezzi</option>
                    <option value="Volantini">Volantini</option>
                </select>
            </div>

            <div class="control-group" id="agenteControlGroup">
                <label for="agenteSelect">Codice Agente</label>
                <select id="agenteSelect">
                    <option value="">Tutti gli agenti</option>
                </select>
            </div>

            <div class="control-group">
                <label for="searchInput">Ricerca Globale</label>
                <input type="text" id="searchInput" placeholder="Cerca...">
            </div>

            <div class="button-group">
                <button class="btn-primary" onclick="caricaDati()">Carica Dati</button>
                <button class="btn-secondary" onclick="resetFiltri()">Reset Filtri</button>
            </div>
        </div>

        <div class="stats-panel">
            <div class="stat-card">
                <h3>Totale Record</h3>
                <div class="stat-value" id="totalRecords">0</div>
            </div>
            <div class="stat-card">
                <h3>Ultimo Aggiornamento</h3>
                <div class="stat-value" id="lastUpdate">-</div>
            </div>
            <div class="stat-card">
                <h3>Record Filtrati</h3>
                <div class="stat-value" id="filteredRecords">0</div>
            </div>
            <div class="stat-card">
                <h3>Record Duplicati</h3>
                <div class="stat-value" id="duplicateRecords">0</div>
            </div>
        </div>

        <div id="tableContainer"></div>

        <div class="export-options">
            <button class="btn-secondary" onclick="esportaCSV()">Esporta CSV</button>
            <button class="btn-secondary" onclick="esportaExcel()">Esporta Excel</button>
        </div>
    </div>

    <script>
        let table;
        let currentData = [];
        let duplicateCount = 0;

        const tableKeyFields = {
            'Canvass': ['Cod'],
            'Clienti': ['CodCliente'],
            'Destinatari': ['CodiceSede'],
            'Ordini': ['Numero Ordine'],
            'Volantini_prezzi': ['CodiceVolantino', 'Cod'],
            'Volantini': ['CodiceVolantino']
        };

        function detectDuplicates(data, keyFields) {
            const recordMap = new Map();
            const duplicates = [];

            data.forEach(record => {
                const key = keyFields.map(k => record[k]).join('|');
                if (recordMap.has(key)) {
                    duplicates.push(record);
                } else {
                    recordMap.set(key, record);
                }
            });

            return duplicates;
        }

async function caricaDati() {
    const tableSelect = document.getElementById('tableSelect');
    const selectedTable = tableSelect.value;

    if (!selectedTable) {
        alert('Seleziona una tabella');
        return;
    }

    try {
        // Aggiungi un parametro unico (timestamp) per bypassare la cache
        const url = 'AppData/db/NewGrieco.json?' + new Date().getTime();
        const response = await fetch(url, { cache: "no-store" });
        const data = await response.json();
        currentData = data[selectedTable] || [];

                // Determina i campi chiave per la tabella selezionata
                const keyFields = tableKeyFields[selectedTable] || [];

                // Rileva i duplicati
                if (keyFields.length > 0) {
                    const duplicates = detectDuplicates(currentData, keyFields);
                    duplicateCount = duplicates.length;
                } else {
                    duplicateCount = 0;
                }

                // Gestisci il campo CodiceAgente
                const hasCodiceAgente = currentData.some(record => 'CodiceAgente' in record);

                const agenteControlGroup = document.getElementById('agenteControlGroup');
                const agenteSelect = document.getElementById('agenteSelect');

                if (hasCodiceAgente) {
                    // Mostra il selettore dell'agente
                    agenteControlGroup.classList.remove('hidden');

                    // Popola il selettore degli agenti
                    agenteSelect.innerHTML = '<option value="">Tutti gli agenti</option>';

                    const agentiSet = new Set();
                    currentData.forEach(record => {
                        if (record.CodiceAgente) {
                            agentiSet.add(record.CodiceAgente);
                        }
                    });

                    [...agentiSet].sort().forEach(agente => {
                        const option = document.createElement('option');
                        option.value = agente;
                        option.textContent = agente;
                        agenteSelect.appendChild(option);
                    });

                    // Aggiungi event listener
                    agenteSelect.onchange = function() {
                        if (table) {
                            const selectedAgente = this.value;
                            if (selectedAgente) {
                                table.setFilter('CodiceAgente', '=', selectedAgente);
                            } else {
                                table.removeFilter('CodiceAgente', '=', selectedAgente);
                            }
                            aggiornaStatistiche();
                        }
                    };
                } else {
                    // Nascondi il selettore dell'agente
                    agenteControlGroup.classList.add('hidden');
                    agenteSelect.innerHTML = '<option value="">Tutti gli agenti</option>';
                }

                // Configura le colonne dinamicamente
                const columns = Object.keys(currentData[0] || {}).map(key => ({
                    title: key,
                    field: key,
                    sorter: 'string',
                    headerFilter: true
                }));

                // Inizializza Tabulator
                table = new Tabulator('#tableContainer', {
                    data: currentData,
                    columns: columns,
                    pagination: 'local',
                    paginationSize: 20,
                    layout: 'fitDataFill',
                    responsiveLayout: 'collapse',
                    initialSort: [
                        { column: keyFields[0] || Object.keys(currentData[0] || {})[0], dir: 'asc' }
                    ]
                });

                // Event listener per la ricerca globale
                document.getElementById('searchInput').addEventListener('keyup', function(e) {
                    if (table) {
                        const searchTerm = this.value;
                        table.setFilter(function(data, filterParams) {
                            const term = filterParams.term.toLowerCase();
                            for (const field in data) {
                                const value = data[field];
                                if (value && value.toString().toLowerCase().includes(term)) {
                                    return true;
                                }
                            }
                            return false;
                        }, { term: searchTerm });
                        aggiornaStatistiche();
                    }
                });

                aggiornaStatistiche();
            } catch (error) {
                console.error('Errore durante il caricamento dei dati:', error);
            }
        }

        function aggiornaStatistiche() {
            if (table) {
                document.getElementById('totalRecords').textContent = currentData.length;
                document.getElementById('filteredRecords').textContent = table.getDataCount('active');
                document.getElementById('duplicateRecords').textContent = duplicateCount;

                // Trova l'ultimo aggiornamento
                const dateFields = ['DbDataAgg', 'DataAgg', 'DataAgg1', 'DataAgg2'];
                const lastUpdate = currentData.reduce((max, record) => {
                    const dateStr = dateFields.map(field => record[field]).find(date => date);
                    if (dateStr) {
                        const dateParts = dateStr.split(/[- :/]/);
                        const date = new Date(dateParts[2], dateParts[1] - 1, dateParts[0]);
                        return date > max ? date : max;
                    }
                    return max;
                }, new Date(0));

                document.getElementById('lastUpdate').textContent = lastUpdate.getTime() > 0 ?
                    lastUpdate.toLocaleDateString('it-IT') : '-';
            }
        }

        function resetFiltri() {
            if (table) {
                table.clearFilter(true);
                document.getElementById('searchInput').value = '';
                document.getElementById('agenteSelect').value = '';
                aggiornaStatistiche();
            }
        }

        function esportaCSV() {
            if (table) {
                table.download('csv', 'dati_export.csv', { delimiter: ';' });
            }
        }

        function esportaExcel() {
            if (table) {
                table.download('xlsx', 'dati_export.xlsx', { sheetName: 'Dati' });
            }
        }

        // Inizializza l'applicazione
        function inizializzaApp() {
            // Non è necessario fare nulla qui poiché ora gestiamo tutto in caricaDati()
        }

        window.onload = inizializzaApp;
    </script>
</body>
</html>
