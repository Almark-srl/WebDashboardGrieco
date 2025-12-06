<?php
// UpdateDbJson.php

// Includi la funzione di logging
require_once 'LogDbJson.php';

// Funzione per ottenere i campi chiave per ogni tabella
function getKeyFields($table) {
    switch ($table) {
        case 'Canvass':
            return ['Cod'];
        case 'Clienti':
            return ['CodCliente'];
        case 'Destinatari':
            return ['CodiceSede'];
        case 'Ordini':
            return ['Numero Ordine'];
        case 'Volantini_prezzi':
            return ['CodiceVolantino', 'Cod'];
        case 'Volantini':
            return ['CodiceVolantino'];
        default:
            return [];
    }
}

// Funzione per ottenere la lista delle tabelle valide (il tuo schema)
function getValidTables() {
    return [
        'Canvass',
        'Clienti',
        'Destinatari',
        'Ordini',
        'Volantini_prezzi',
        'Volantini'
    ];
}

// Funzione per ottenere la chiave composta di un record
function getCompositeKey($record, $keyFields, &$missingKeys = []) {
    $keyValues = [];
    foreach ($keyFields as $keyField) {
        if (isset($record[$keyField]) && !empty($record[$keyField])) {
            $keyValues[] = $record[$keyField];
        } else {
            // Campo chiave mancante o vuoto, aggiungilo alla lista
            $missingKeys[] = $keyField;
        }
    }
    if (!empty($missingKeys)) {
        // Se ci sono campi mancanti, non possiamo creare la chiave
        return null;
    }
    return implode('|', $keyValues);
}

// Funzione per mappare i campi come specificato
function mapRecord($table, $record, $codiceAgente) {
    $mappedRecord = [];

    switch ($table) {
        case 'Canvass':
            $mappedRecord = [
                'Cod' => (string)$record['cod_articolo'],
                'Ean' => (string)$record['codice_ean'],
                'Descrizione' => (string)$record['descrizione_articolo'],
                'Prezzo' => (double)$record['prezzo_cessione'],
                'Sconto' => (double)$record['sconto'],
                'Um' => (string)$record['um_in_imb_di_cessione'],
                'Pz_um' => (double)$record['qta_in_imb_di_cessione'],
                'Iva' => (double)$record['aliquota_iva'],
                'Giacenza' => (double)$record['giacenza'],
            ];
            break;

        case 'Clienti':
            $mappedRecord = [
                'CodiceAgente' => (string)$codiceAgente,
                'CodCliente' => (string)$record['PMCPEC'],
                'RagioneSociale' => (string)$record['PMXPEC'],
                'Indirizzo' => trim((string)$record['PMXPIA'] . ' ' . $record['PMXDIA'] . ' ' . $record['PMNCIA']),
                'CAP' => (string)$record['PMCAIA'],
                'Città' => (string)$record['PMXLIA'],
                'Provincia' => (string)$record['PMUPIA'],
                'Telefono' => trim((string)$record['PMNPIA'] . ' ' . $record['PMNTIA']),
                'Telefono2' => (string)$record['PMNFIA'],
                'DataAgg' => (string)$record['PMDAGR'],
            ];
            break;

        case 'Destinatari':
            $indirizzo = trim((string)$record['NDXPIC'] . ' ' . $record['NDXDIC'] . ' ' . $record['NDNCIC']);
            $telefono = trim((string)$record['NDNPIC'] . ' ' . $record['NDNTIC']);
            $provvVett = str_replace('VET', '', $record['NDCSTD']);
            $provvVett = (double)$provvVett; // Gestisce intero e decimali

            $mappedRecord = [
                'CodiceAgente' => (string)$codiceAgente,
                'CodCliente' => (string)$record['PMCPEC'],
                'CodiceSede' => (string)$record['NDCDST'],
                'RagioneSocialeSede' => trim((string)$record['NDXDST']),
                'Indirizzo' => $indirizzo,
                'CAP' => (string)$record['NDCAIC'],
                'Città' => trim((string)$record['NDXLIC']),
                'Provincia' => trim((string)$record['NDUPIC']),
                'Telefono' => $telefono,
                'Telefono2' => trim((string)$record['NDNFIC']),
                'DataAgg1' => (string)$record['NDDIRA'],
                'ProvvVett' => $provvVett,
                'DataAgg2' => (string)$record['NDDAGR'],
            ];
            break;

        case 'Ordini':
            $mappedRecord = [
                'CodiceAgente' => (string)$codiceAgente,
                'CodCliente' => (string)$record['UDCDST'],
                'RagioneSociale' => (string)$record['NDXDST'],
                'Cod.Listino' => (string)$record['UDVOLC'],
                'Listino' => (string)$record['UDVOLD'],
                'Data Ordine' => (string)$record['UDDORD'],
                'Numero Ordine' => (string)$record['UDNTOC'],
                'Data Fattura' => (string)$record['UDDDAT'],
                'N. Fattura' => (string)$record['UDNRRC'],
                '€ ivato ordine' => (double)$record['UDVLOR'],
                '€ ivato fattura' => (double)$record['UDVDOL'],
                'Colli ordinati' => (double)$record['UDQIMB'],
                'Colli Consegnati' => (double)$record['UDNCFS'],
                'Stato ordine' => (string)$record['UDCSL'],
            ];
            break;

        case 'Volantini_prezzi':
            $mappedRecord = [
                'CodiceVolantino' => isset($record['cod_volantino']) ? (string)$record['cod_volantino'] : null,
                'Cod' => isset($record['codice_articolo']) ? (string)$record['codice_articolo'] : null,
                'Ean' => (string)$record['codice_ean'],
                'Descrizione' => (string)$record['descrizione_articolo'],
                'PrezzoVolantino' => (double)$record['prezzo_cessione'],
                'Um' => (string)$record['um_in_imb_di_cessione'],
                'Pz_um' => (double)$record['qta_in_imb_di_cessione'],
                'Iva' => (double)$record['aliquota_iva'],
                'Giacenza' => (double)$record['giacenza'],
                'Sconto' => (double)$record['sconto'],
            ];
            break;

        case 'Volantini':
            $mappedRecord = [
                'CodiceVolantino' => isset($record['cod_volantino']) ? (string)$record['cod_volantino'] : null,
                'DescrizioneVolantino' => isset($record['descrizione_volantino']) ? (string)$record['descrizione_volantino'] : '',
                'DataInizioVolantino' => isset($record['data_inizio_volantino']) ? (string)$record['data_inizio_volantino'] : '',
                'DataFineVolantino' => isset($record['data_fine_volantino']) ? (string)$record['data_fine_volantino'] : '',
                'DataEstrazioneVolantino' => isset($record['data_estrazione']) ? (string)$record['data_estrazione'] : '',
            ];
            break;

        default:
            // Tabella sconosciuta
            break;
    }

    return $mappedRecord;
}

function updateDatabase($uploadedFile, $codiceAgente) {
    // Aggiungi un divisore all'inizio del blocco di operazioni
    logMessage(""); // Prima riga vuota
	logMessage("***** Inizio aggiornamento per file: " . basename($uploadedFile) . " *****");

    // Logga data e ora di inizio delle operazioni di update del db locale
    logMessage("Data e ora di inizio delle operazioni di update del database locale");

    // Percorso al database JSON locale
    $databaseDir = __DIR__ . '/appdata/db';
    $databaseFile = $databaseDir . '/NewGrieco.json';

    // Leggi il file JSON ricevuto
    $jsonData = file_get_contents($uploadedFile);
    $data = json_decode($jsonData, true);

    if ($data === null) {
        echo "Errore: Impossibile decodificare il file JSON.\n";
        logMessage("Errore di decodifica JSON per file: " . basename($uploadedFile));
        // Aggiungi un divisore per indicare la fine del blocco in caso di errore
        logMessage("***** Fine aggiornamento per file: " . basename($uploadedFile) . " *****");
        // Aggiungi una linea vuota per separare i blocchi
        logMessage("");
        exit;
    }

    // Leggi il file del database se esiste, altrimenti inizia con un database vuoto
    if (file_exists($databaseFile)) {
        $dbData = json_decode(file_get_contents($databaseFile), true);
        if ($dbData === null) {
            echo "Errore: Impossibile decodificare il database JSON.\n";
            logMessage("Errore di decodifica del database JSON.");
            // Aggiungi un divisore per indicare la fine del blocco in caso di errore
            logMessage("***** Fine aggiornamento per file: " . basename($uploadedFile) . " *****");
            // Aggiungi una linea vuota per separare i blocchi
            logMessage("");
            exit;
        }
    } else {
        $dbData = [];
    }

    // Crea un array associativo per ogni tabella con le chiavi composte e imposta "Attivo" a false
    $dbDataAssoc = [];
    foreach ($dbData as $table => $records) {
        $dbDataAssoc[$table] = [];
        $keyFields = getKeyFields($table);

        foreach ($records as $record) {
            $compositeKey = getCompositeKey($record, $keyFields);
            if ($compositeKey !== null) {
                $dbDataAssoc[$table][$compositeKey] = $record;
                // Imposta "Attivo" a false inizialmente
                $dbDataAssoc[$table][$compositeKey]['Attivo'] = false;
            }
        }
    }

    // Inizializza contatori per il logging
    $tableStats = [];
    // Inizializza un array per raccogliere le tabelle ignorate
    $ignoredTables = [];

    // Ottieni la lista delle tabelle valide dal tuo schema
    $validTables = getValidTables();

    // Ora processiamo i dati JSON ricevuti
    foreach ($data as $table => $records) {
        // Mappatura dei nomi delle tabelle se necessario
        $originalTable = $table; // Manteniamo il nome originale per riferimento
        if ($table == 'Volantini_r') {
            $table = 'Volantini_prezzi';
        } elseif ($table == 'Volantini_t') {
            $table = 'Volantini';
        }

        // Controlla se la tabella è nel tuo schema
        if (!in_array($table, $validTables)) {
            // Aggiungi la tabella ignorata all'array
            $ignoredTables[] = $originalTable;
            continue;
        }

        // Inizializza la tabella se non esiste
        if (!isset($dbDataAssoc[$table])) {
            $dbDataAssoc[$table] = [];
            logMessage("Tabella creata: $table");
        }

        $keyFields = getKeyFields($table);

        // Inizializza contatori per la tabella corrente
        if (!isset($tableStats[$table])) {
            $tableStats[$table] = ['added' => 0, 'updated' => 0, 'total' => 0];
        }

        foreach ($records as $record) {
            $tableStats[$table]['total']++;

            // Mappa i campi come specificato
            $mappedRecord = mapRecord($table, $record, $codiceAgente);

            // Ottieni la chiave composta
            $missingKeys = [];
            $compositeKey = getCompositeKey($mappedRecord, $keyFields, $missingKeys);
            if ($compositeKey === null) {
                // Non possiamo procedere senza chiave composta
                $missingKeysStr = implode(', ', $missingKeys);
                logMessage("Record saltato in $table: chiave composta mancante. Campi mancanti: $missingKeysStr");
                // Logga il record problematico per analisi
                logMessage("Record problematico: " . json_encode($mappedRecord));
                continue;
            }

            // Aggiorna o aggiungi il record
            if (isset($dbDataAssoc[$table][$compositeKey])) {
                // Record esistente, aggiorna i campi eccetto i campi chiave
                foreach ($mappedRecord as $field => $value) {
                    if (!in_array($field, $keyFields)) {
                        $dbDataAssoc[$table][$compositeKey][$field] = $value;
                    }
                }
                // Imposta "DbDataAgg" alla data e ora corrente
                $dbDataAssoc[$table][$compositeKey]['DbDataAgg'] = date('Y-m-d H:i:s');
                // Imposta "Attivo" a true
                $dbDataAssoc[$table][$compositeKey]['Attivo'] = true;

                $tableStats[$table]['updated']++;
            } else {
                // Nuovo record, aggiungilo
                $mappedRecord['DbDataAgg'] = date('Y-m-d H:i:s');
                $mappedRecord['Attivo'] = true;
                $dbDataAssoc[$table][$compositeKey] = $mappedRecord;

                $tableStats[$table]['added']++;
            }
        }
    }

    // Aggiungi tutte le tabelle ignorate in un unico log, se ce ne sono
    if (!empty($ignoredTables)) {
        // Rimuovi duplicati se ci sono
        $ignoredTables = array_unique($ignoredTables);
        $ignoredTablesStr = implode(', ', $ignoredTables);
        logMessage("Tabelle ignorate perché non presenti nello schema: $ignoredTablesStr");
    }

    // Rimuovi le tabelle non presenti nello schema dal database locale (opzionale)
    foreach (array_keys($dbDataAssoc) as $tableInDb) {
        if (!in_array($tableInDb, $validTables)) {
            unset($dbDataAssoc[$tableInDb]);
            logMessage("Tabella $tableInDb rimossa dal database locale perché non presente nello schema.");
        }
    }

    // Converte dbDataAssoc di nuovo in array normali
    $dbData = [];
    foreach ($dbDataAssoc as $table => $assocRecords) {
        $dbData[$table] = array_values($assocRecords);
    }

    // Salva i dati aggiornati nel file JSON
    file_put_contents($databaseFile, json_encode($dbData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    // Logga le statistiche delle operazioni
    foreach ($tableStats as $table => $stats) {
        logMessage("Tabella $table: Totale record elaborati: {$stats['total']}, Record aggiunti: {$stats['added']}, Record aggiornati: {$stats['updated']}");
    }

    logMessage("Database JSON aggiornato.");

    // Logga data e ora di fine delle operazioni di update del db locale
    logMessage("Data e ora di fine delle operazioni di update del database locale");

    // Aggiungi un divisore alla fine del blocco di operazioni
    logMessage("***** Fine aggiornamento per file: " . basename($uploadedFile) . " *****");
    // Aggiungi una linea vuota per separare i blocchi
    logMessage("");
}
?>
