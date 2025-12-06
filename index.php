<?php require_once 'auth_check.php'; ?>

<!DOCTYPE html>
<html lang="it">

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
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

        .header {
            background-color: var(--primary-color);
            color: white;
            padding: 1rem 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .header h1 {
            margin: 0;
            font-size: 2rem;
        }

        #buttonContainer {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            max-width: 1200px;
            margin: 40px auto;
            padding: 20px;
        }

        button {
            padding: 15px;
            font-size: 16px;
            background-color: var(--accent-color);
            color: white;
            border: none;
            border-radius: 8px;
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

        @media (max-width: 768px) {
            #buttonContainer {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <h1>Dashboard</h1>
    </header>

    <div id="buttonContainer">
            <button onclick="location.href='Ordini.php'">Ordini</button>
                <button onclick="location.href='MagazziniAcqui.php'">Magazzini Acqui</button>
        <button onclick="location.href='DbViewer.php'">DB Viewer</button>
                <button onclick="location.href='UploadJson.php'">Upload Json</button>
        <button onclick="location.href='ConvertiFatture.php'">Converti Fatture</button>
        <button onclick="location.href='CsvXlsxConverter.php'">CSV ↔ XLSX Converter</button>
        <button onclick="location.href='Unificatore.php'">Unificatore</button>
        <button onclick="location.href='log.php'">Log Db Update</button>
    </div>
</body>
</html>
