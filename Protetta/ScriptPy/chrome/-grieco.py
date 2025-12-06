import argparse
import json
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.common.keys import Keys
from selenium.webdriver.chrome.service import Service
from selenium.webdriver.chrome.options import Options
from webdriver_manager.chrome import ChromeDriverManager
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
import time
import requests
from datetime import datetime

# Funzione per caricare la configurazione
def load_config(config_name):
    with open("config.json", "r") as f:
        config = json.load(f)
    return config.get(config_name)

# Parser per passare la configurazione da usare tramite riga di comando
parser = argparse.ArgumentParser(description="Esegui lo script con una configurazione specifica.")
parser.add_argument('--config', required=True, help="Nome della configurazione da usare (es: config1, config2)")
args = parser.parse_args()

# Carica la configurazione scelta
config = load_config(args.config)

if config is None:
    print(f"Errore: configurazione '{args.config}' non trovata.")
    exit(1)

# Assegna i valori dalla configurazione caricata
URL_SELENIUM = config['url_selenium']
USERNAME_SELENIUM = config['username_selenium']
PASSWORD_SELENIUM = config['password_selenium']
URL_UPLOAD = config['url_upload']
USERNAME_HTTP = config['username_http']
PASSWORD_HTTP = config['password_http']
CODICE_AGENTE = config['codice_agente']
SHOW_BROWSER = False  # Mostra o nasconde il browser (headless se False)

# Inizializza le opzioni di Chrome
chrome_options = Options()
if not SHOW_BROWSER:
    chrome_options.add_argument("--headless")

service = Service(ChromeDriverManager().install())
driver = webdriver.Chrome(service=service, options=chrome_options)

driver.get(URL_SELENIUM)
print("Pagina di login caricata")

try:
    username_field = WebDriverWait(driver, 20).until(
        EC.presence_of_element_located((By.CSS_SELECTOR, 'input[placeholder="Email Address"]'))
    )
    password_field = WebDriverWait(driver, 20).until(
        EC.presence_of_element_located((By.CSS_SELECTOR, 'input[placeholder="Password"]'))
    )

    username_field.send_keys(USERNAME_SELENIUM)
    password_field.send_keys(PASSWORD_SELENIUM)
    password_field.send_keys(Keys.RETURN)

    time.sleep(5)
    print("Login inviato, attendo la pagina successiva...")

    WebDriverWait(driver, 30).until(
        EC.presence_of_element_located((By.CSS_SELECTOR, 'a[href="/ordini"]'))
    )
    print("Link agli ordini trovato")
    
    time.sleep(2)
    driver.get('https://raccolta-ordini-newgrieco.ditechonline.it/ordini')

    time.sleep(5)
    print("Pagina degli ordini caricata")

    # Estrarre i dati da IndexedDB
    indexed_db_data = driver.execute_script('''
        return new Promise((resolve, reject) => {
            var request = indexedDB.open("ROAG_DB", 1);
            request.onsuccess = function(event) {
                var db = event.target.result;
                var stores = {};
                var objectStoreNames = Array.from(db.objectStoreNames);
                var count = objectStoreNames.length;
                if (count === 0) {
                    reject("Nessun object store trovato nel database.");
                    return;
                }
                objectStoreNames.forEach(function(storeName) {
                    var transaction = db.transaction([storeName], "readonly");
                    var objectStore = transaction.objectStore(storeName);
                    var getAllRequest = objectStore.getAll();
                    getAllRequest.onsuccess = function(event) {
                        stores[storeName] = event.target.result;
                        if (Object.keys(stores).length === count) {
                            resolve(stores);
                        }
                    };
                    getAllRequest.onerror = function(event) {
                        reject("Errore nel recupero dei dati dall'object store: " + storeName);
                    };
                });
            };
            request.onerror = function(event) {
                reject("Errore nell'apertura del database: " + event.target.errorCode);
            };
        });
    ''')

    timestamp = datetime.now().strftime('%Y%m%d%H%M%S')
    filename = f"{timestamp}_{CODICE_AGENTE}.json"

    indexed_db_json = json.dumps(indexed_db_data, indent=4)

    with open(filename, "w") as file:
        file.write(indexed_db_json)

    print(f"IndexedDB estratto e salvato con successo come {filename}.")

    payload = {'filename': filename, 'type': 'indexeddb'}
    with open(filename, "rb") as f:
        files = {'file': f}
        response = requests.post(URL_UPLOAD, files=files, data=payload, auth=(USERNAME_HTTP, PASSWORD_HTTP))

    if response.status_code == 200 and response.text == "success":
        print("File IndexedDB inviato e salvato con successo.")
    else:
        print(f"Errore durante l'invio del file: {response.status_code}, Risposta: {response.text}")

except Exception as e:
    print(f"Errore durante la ricerca dell'elemento: {e}")

finally:
    driver.quit()
    print("Il browser è stato chiuso.")
