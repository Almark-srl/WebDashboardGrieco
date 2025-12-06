import argparse
import json
import logging
import sys
import threading
import itertools
import time
from datetime import datetime
from io import BytesIO
from logging.handlers import TimedRotatingFileHandler
import os

import requests
from colorama import Fore, Style, init
from selenium import webdriver
from selenium.common.exceptions import (
    NoSuchElementException,
    TimeoutException,
    WebDriverException,
)
from selenium.webdriver.chrome.service import Service
from selenium.webdriver.chrome.options import Options
from selenium.webdriver.common.by import By
from selenium.webdriver.common.keys import Keys
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.support.ui import WebDriverWait
from webdriver_manager.chrome import ChromeDriverManager

# Inizializza colorama per i colori della console
init()

# Funzione per caricare la configurazione
def load_config(config_name):
    try:
        with open("config.json", "r") as f:
            config = json.load(f)
        configs = config.get("configs", {})
        settings = config.get("settings", {})
        selected_config = configs.get(config_name)
        if not selected_config:
            logger.error(f"Configurazione '{config_name}' non trovata nel file 'config.json'.")
            print_matrix_message(f"Errore: configurazione '{config_name}' non trovata.")
            sys.exit(1)
        return selected_config, settings
    except FileNotFoundError:
        print_matrix_message("Errore: Il file 'config.json' non è stato trovato.")
        sys.exit(1)
    except json.JSONDecodeError as e:
        print_matrix_message(f"Errore: Errore nel parsing del file 'config.json': {e}")
        sys.exit(1)

# Parser per passare la configurazione da usare tramite riga di comando
def parse_arguments():
    parser = argparse.ArgumentParser(description="Esegui lo script con una configurazione specifica.")
    parser.add_argument('--config', required=True, help="Nome della configurazione da usare (es: config1, config2)")
    return parser.parse_args()

# Configura il logging con rotazione dei log
def setup_logging(log_settings):
    logger = logging.getLogger(__name__)
    logger.setLevel(getattr(logging, log_settings.get("log_level", "INFO").upper(), logging.INFO))

    handler = TimedRotatingFileHandler(
        log_settings.get("log_file", "script.log"),
        when=log_settings.get("log_rotation_when", "midnight"),
        interval=log_settings.get("log_rotation_interval", 1),
        backupCount=log_settings.get("log_rotation_backup_count", 7)
    )
    handler.setLevel(getattr(logging, log_settings.get("log_level", "INFO").upper(), logging.INFO))

    formatter = logging.Formatter(log_settings.get("formatter", "%(asctime)s - %(levelname)s - %(message)s"))
    handler.setFormatter(formatter)

    logger.addHandler(handler)
    return logger

# Funzione per stampare messaggi in stile Matrix
def print_matrix_message(message):
    print(Fore.GREEN + Style.BRIGHT + message + Style.RESET_ALL)

# Funzione per una barra di avanzamento animata
class ProgressBar:
    def __init__(self, message="Invio dei dati al server..."):
        self.stop_running = False
        self.thread = threading.Thread(target=self.animate)
        self.message = message

    def animate(self):
        for c in itertools.cycle(["|", "/", "-", "\\"]):
            if self.stop_running:
                break
            sys.stdout.write(f"\r{self.message} {c} ")
            sys.stdout.flush()
            time.sleep(0.1)
        sys.stdout.write("\rFile inviato con successo.            \n")

    def start(self):
        self.stop_running = False
        self.thread.start()

    def stop(self):
        self.stop_running = True
        self.thread.join()

# Funzione principale
def main():
    args = parse_arguments()
    config_name = args.config
    config, settings = load_config(config_name)

    # Configurazioni globali
    log_settings = settings.get("logging", {})
    timeouts = settings.get("timeouts", {})
    retries = settings.get("retries", {})
    monitoring = settings.get("monitoring", {})

    # Setup logging
    global logger
    logger = setup_logging(log_settings)

    # Assegna i valori dalla configurazione caricata
    URL_SELENIUM = config.get('url_selenium')
    USERNAME_SELENIUM = config.get('username_selenium')
    PASSWORD_Selenium = config.get('password_selenium')
    URL_UPLOAD = config.get('url_upload')
    USERNAME_HTTP = config.get('username_http')
    PASSWORD_HTTP = config.get('password_http')
    CODICE_AGENTE = config.get('codice_agente')
    SHOW_BROWSER = config.get('show_browser', False)  # Opzionale: default a False

    # Verifica che tutti i campi necessari siano presenti
    required_fields = [
        'url_selenium', 'username_selenium', 'password_selenium',
        'url_upload', 'username_http', 'password_http', 'codice_agente'
    ]
    for field in required_fields:
        if config.get(field) is None:
            logger.error(f"Campo '{field}' mancante nella configurazione '{config_name}'.")
            print_matrix_message(f"Errore: campo '{field}' mancante nella configurazione.")
            sys.exit(1)

    # Inizializza le opzioni di Chrome
    chrome_options = Options()
    chrome_options.add_argument("--disable-gpu")
    chrome_options.add_argument("--no-sandbox")
    chrome_options.add_argument("--disable-dev-shm-usage")
    chrome_options.add_argument("--log-level=3")  # Imposta il livello di log a 'FATAL'
    chrome_options.add_experimental_option('excludeSwitches', ['enable-logging', 'enable-automation'])  # Esclude i log di logging e automazione
    chrome_options.add_argument("--silent")  # Modalità silenziosa
    if not SHOW_BROWSER:
        chrome_options.add_argument("--headless")  # Abilita modalità headless
    chrome_options.add_argument("--window-size=1920,1080")  # Imposta una dimensione della finestra

    # Crea il servizio con log_path impostato a os.devnull per sopprimere i log di ChromeDriver
    service = Service(ChromeDriverManager().install(), log_path=os.devnull)

    try:
        with webdriver.Chrome(service=service, options=chrome_options) as driver:
            logger.info("Browser avviato con successo.")
            print_matrix_message("Caricamento della pagina di login...")
            driver.get(URL_SELENIUM)

            try:
                # Attendi che i campi di login siano presenti
                username_field = WebDriverWait(driver, timeouts.get("login_timeout", 20)).until(
                    EC.presence_of_element_located((By.CSS_SELECTOR, 'input[placeholder="Email Address"]'))
                )
                password_field = WebDriverWait(driver, timeouts.get("login_timeout", 20)).until(
                    EC.presence_of_element_located((By.CSS_SELECTOR, 'input[placeholder="Password"]'))
                )
            except TimeoutException:
                logger.error("Timeout durante il caricamento dei campi di login.")
                print_matrix_message("Errore: Timeout durante il caricamento dei campi di login.")
                sys.exit(1)

            # Inserisci le credenziali e invia il modulo
            username_field.send_keys(USERNAME_SELENIUM)
            password_field.send_keys(PASSWORD_Selenium)
            password_field.send_keys(Keys.RETURN)
            logger.info("Credenziali inserite, attesa del caricamento della pagina successiva...")
            print_matrix_message("Credenziali inserite, attendere il caricamento della pagina successiva...")
            time.sleep(5)  # Attendi che la pagina si carichi

            # Svuota la cache del browser
            driver.delete_all_cookies()
            driver.execute_script("window.localStorage.clear();")
            driver.execute_script("window.sessionStorage.clear();")
            logger.info("Cache del browser svuotata, caricamento dei dati aggiornati...")
            print_matrix_message("Cache del browser svuotata, caricamento dei dati aggiornati...")

            # Parametri di monitoraggio
            STABLE_COUNT_DURATION = monitoring.get('stable_count_duration', 30)  # Durata di stabilità in secondi
            CHECK_INTERVAL = monitoring.get('check_interval', 5)  # Intervallo di controllo in secondi
            MAX_PAGE_RETRIES = retries.get('max_page_retries', 10)
            MAX_DATA_RETRIES = retries.get('max_data_retries', 10)

            data_loaded = False
            previous_counts = {}
            stable_start_time = None

            for page_attempt in range(1, MAX_PAGE_RETRIES + 1):
                logger.info(f"Tentativo di caricamento pagina ordini {page_attempt} di {MAX_PAGE_RETRIES}...")
                print_matrix_message(f"Tentativo di caricamento pagina ordini {page_attempt} di {MAX_PAGE_RETRIES}...")

                # Carica la pagina degli ordini
                driver.get('https://raccolta-ordini-newgrieco.ditechonline.it/ordini')
                time.sleep(5)  # Attendi che la pagina si carichi
                logger.info("Pagina degli ordini caricata, attesa del caricamento dei dati in IndexedDB...")
                print_matrix_message("Pagina degli ordini caricata, attendere il caricamento dei dati in IndexedDB...")

                try:
                    # Monitoraggio della stabilità del caricamento di tutte le tabelle
                    while True:
                        logger.info("Controllo del caricamento dei dati in tutte le tabelle di IndexedDB...")
                        print_matrix_message("Controllo del caricamento dei dati in tutte le tabelle di IndexedDB...")

                        # Recupera i dati da tutte le tabelle in IndexedDB
                        try:
                            indexed_db_data = driver.execute_script('''
                                return new Promise((resolve, reject) => {
                                    try {
                                        var request = indexedDB.open("ROAG_DB", 1);
                                        request.onsuccess = function(event) {
                                            var db = event.target.result;
                                            var stores = {};
                                            var objectStoreNames = Array.from(db.objectStoreNames);
                                            
                                            if (objectStoreNames.length === 0) {
                                                reject("Nessun object store trovato nel database.");
                                                return;
                                            }

                                            var transaction = db.transaction(objectStoreNames, "readonly");
                                            var completedStores = 0;

                                            objectStoreNames.forEach(storeName => {
                                                var objectStore = transaction.objectStore(storeName);
                                                var getAllRequest = objectStore.getAll();
                                                getAllRequest.onsuccess = function(event) {
                                                    stores[storeName] = event.target.result;
                                                    completedStores++;
                                                    if (completedStores === objectStoreNames.length) {
                                                        resolve(stores);
                                                    }
                                                };
                                                getAllRequest.onerror = function(event) {
                                                    reject("Errore nel recupero dei dati dall'object store '" + storeName + "'.");
                                                };
                                            });
                                        };
                                        request.onerror = function(event) {
                                            reject("Errore nell'apertura del database: " + event.target.errorCode);
                                        };
                                    } catch (e) {
                                        reject("Eccezione nello script IndexedDB: " + e.message);
                                    }
                                });
                            ''')
                        except WebDriverException as e:
                            logger.error(f"Errore durante l'esecuzione dello script IndexedDB: {e}")
                            break

                        # Conta i record per ogni tabella
                        current_counts = {table: len(data) for table, data in indexed_db_data.items()}

                        logger.debug(f"Conteggi attuali: {current_counts}")

                        # Confronta i conteggi attuali con i conteggi precedenti
                        if current_counts == previous_counts:
                            if stable_start_time is None:
                                stable_start_time = time.time()
                                logger.debug("Inizio del timer di stabilità.")
                            elif time.time() - stable_start_time >= STABLE_COUNT_DURATION:
                                data_loaded = True
                                logger.info("Tutte le tabelle di IndexedDB sono state caricate completamente.")
                                print_matrix_message("Tutte le tabelle di IndexedDB sono state caricate completamente.")
                                break
                        else:
                            previous_counts = current_counts
                            stable_start_time = time.time()
                            logger.debug("Aggiornati i conteggi e reset del timer di stabilità.")

                        time.sleep(CHECK_INTERVAL)

                    if data_loaded:
                        break  # Esce dal ciclo esterno se i dati sono stati caricati
                except Exception as e:
                    logger.error(f"Errore durante il monitoraggio dei dati: {e}")
                    continue  # Passa al prossimo tentativo di pagina

            if not data_loaded:
                logger.error("Errore: Dati in IndexedDB incompleti dopo diversi tentativi. Riprovare più tardi.")
                print_matrix_message("Errore: Dati in IndexedDB incompleti dopo diversi tentativi. Riprovare più tardi.")
                sys.exit(1)

            # Riepilogo dei record per ciascuna tabella
            logger.info("Riepilogo dei record in IndexedDB:")
            print_matrix_message("Riepilogo dei record in IndexedDB:")
            for table, count in previous_counts.items():
                logger.info(f" - {table}: {count} record")
                print_matrix_message(f" - {table}: {count} record")

            # Estratto con successo i dati da IndexedDB
            timestamp = datetime.now().strftime('%Y%m%d%H%M%S')
            filename = f"{timestamp}_{CODICE_AGENTE}.json"

            # Converte i dati JSON in un file-like object
            indexed_db_json = json.dumps(indexed_db_data, indent=4)
            file_like_object = BytesIO(indexed_db_json.encode('utf-8'))

            # Invio dei dati al server con barra di avanzamento
            progress_bar = ProgressBar()
            progress_bar.start()
            payload = {'filename': filename, 'type': 'indexeddb'}
            files = {'file': ('indexeddb.json', file_like_object)}

            try:
                response = requests.post(
                    URL_UPLOAD,
                    files=files,
                    data=payload,
                    auth=(USERNAME_HTTP, PASSWORD_HTTP),
                    timeout=timeouts.get("upload_timeout", 60)  # Timeout configurabile
                )
                progress_bar.stop()

                if response.status_code == 200 and "success" in response.text.lower():
                    logger.info("File IndexedDB inviato e salvato con successo.")
                    print_matrix_message("File IndexedDB inviato e salvato con successo.")
                else:
                    logger.error(f"Errore durante l'invio del file: {response.status_code}, Risposta: {response.text}")
                    print_matrix_message(f"Errore durante l'invio del file: {response.status_code}, Risposta: {response.text}")

            except requests.Timeout:
                progress_bar.stop()
                logger.error("Timeout durante l'invio dei dati al server.")
                print_matrix_message("Timeout durante l'invio dei dati al server.")
            except requests.RequestException as e:
                progress_bar.stop()
                logger.error(f"Errore nella richiesta HTTP: {e}")
                print_matrix_message(f"Errore nella richiesta HTTP: {e}")

    except WebDriverException as e:
        logger.error(f"Errore con Selenium WebDriver: {e}")
        print_matrix_message(f"Errore con Selenium WebDriver: {e}")
        sys.exit(1)
    except Exception as e:
        logger.error(f"Errore inaspettato: {e}")
        print_matrix_message(f"Errore inaspettato: {e}")
        sys.exit(1)
    finally:
        logger.info("Il browser è stato chiuso.")
        print_matrix_message("Il browser è stato chiuso.")

if __name__ == "__main__":
    main()
