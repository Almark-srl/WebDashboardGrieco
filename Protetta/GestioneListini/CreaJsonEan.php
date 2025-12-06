<?php
require 'vendor/autoload.php'; // Assicurati di includere l'autoload di Composer

use PhpOffice\PhpSpreadsheet\IOFactory;

function creaEanFamigliaMarcaJson($filePath) {
    $spreadsheet = IOFactory::load($filePath);
    $sheet = $spreadsheet->getActiveSheet();
    $data = [];

    foreach ($sheet->getRowIterator(2) as $row) { // Inizia dalla riga 2 per saltare l'intestazione
        $cellIterator = $row->getCellIterator();
        $cellIterator->setIterateOnlyExistingCells(false);

        $cells = [];
        foreach ($cellIterator as $cell) {
            $cells[] = $cell->getValue();
        }

        $ean = $cells[0]; // Assumi che la prima colonna sia EAN
        $descrizione = $cells[1]; // Colonna con la descrizione
        $famigliaInterna = $cells[2]; // Colonna con la famiglia interna
        $marca = $cells[3]; // Colonna con la marca

        if (!empty($ean)) {
            $data[$ean] = [
                "Descrizione" => $descrizione,
                "Famiglia" => $famigliaInterna,
                "Marca" => $marca
            ];
        }
    }

    $outputPath = __DIR__ . '/GestioneListini/appdata/db/ean_famiglia_marca.json';
    if (!is_dir(__DIR__ . '/GestioneListini/appdata/db')) {
        mkdir(__DIR__ . '/GestioneListini/appdata/db', 0777, true); // Crea la cartella se non esiste
    }

    file_put_contents($outputPath, json_encode($data, JSON_PRETTY_PRINT));
    echo "File ean_famiglia_marca.json creato con successo!";
}

// Percorso al tuo file Excel (aggiorna il percorso con il nome corretto del file)
creaEanFamigliaMarcaJson(__DIR__ . '/nome_del_tuo_file_excel_ean.xlsx');
