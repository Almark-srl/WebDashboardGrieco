<?php
require 'vendor/autoload.php'; // Assicurati di includere l'autoload di Composer

use PhpOffice\PhpSpreadsheet\IOFactory;

function creaAssociazioniFamiglieJson($filePath) {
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

        $fornitore = $cells[0]; // Assumi che la prima colonna sia il nome del fornitore
        $famigliaFornitore = $cells[1]; // Colonna con la famiglia del fornitore
        $famigliaNostra = $cells[2]; // Colonna con la famiglia interna

        if (!empty($fornitore) && !empty($famigliaFornitore) && !empty($famigliaNostra)) {
            if (!isset($data[$fornitore])) {
                $data[$fornitore] = [];
            }
            $data[$fornitore][$famigliaFornitore] = $famigliaNostra;
        }
    }

    file_put_contents(__DIR__ . '/GestioneListini/appdata/db/associazioni_famiglie.json', json_encode($data, JSON_PRETTY_PRINT));
    echo "File associazioni_famiglie.json creato con successo!";
}

// Percorso al tuo file Excel
creaAssociazioniFamiglieJson(__DIR__ . '/tuo_file_excel.xlsx');
