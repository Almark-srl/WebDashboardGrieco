import logging
import time
import os
import json
from datetime import datetime
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.chrome.service import Service
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.common.exceptions import (
    StaleElementReferenceException, 
    NoSuchElementException, 
    TimeoutException
)
from webdriver_manager.chrome import ChromeDriverManager
from logging.handlers import RotatingFileHandler
from tqdm import tqdm
import subprocess
from bs4 import BeautifulSoup, Comment
import requests

# Definisci la directory di log
LOG_DIR = "EstrazioneImmaginiLog"

# Crea la directory di log se non esiste
if not os.path.exists(LOG_DIR):
    os.makedirs(LOG_DIR)

# Classe per filtrare i messaggi di log indesiderati
class ExcludeFilter(logging.Filter):
    def filter(self, record):
        exclude_messages = [
            "CompositorFrameSinkSupport::MaybeSubmitCompositorFrame, LatencyInfo vector size",
            "Created TensorFlow Lite XNNPACK delegate for CPU."
        ]
        return not any(msg in record.getMessage() for msg in exclude_messages)

# Funzione per creare un handler di log file con timestamp
def create_file_handler():
    timestamp = datetime.now().strftime("%Y%m%d_%H%M%S")
    log_filename = os.path.join(LOG_DIR, f"login_log_{timestamp}.log")
    handler = RotatingFileHandler(log_filename, maxBytes=5*1024*1024, backupCount=2)
    handler.setLevel(logging.DEBUG)  # Registra tutti i livelli
    formatter = logging.Formatter("%(asctime)s - %(levelname)s - %(message)s")
    handler.setFormatter(formatter)
    handler.addFilter(ExcludeFilter())  # Aggiungi filtro per escludere messaggi
    return handler

# Configura il logger
logger = logging.getLogger()
logger.setLevel(logging.DEBUG)
file_handler = create_file_handler()
logger.addHandler(file_handler)
# Rimuovi tutti gli altri handler (es. console handler) per evitare output indesiderati
logger.handlers = [file_handler]

# Carica le configurazioni da AppSettings.json
def load_config(config_path="AppSettings.json"):
    if not os.path.isfile(config_path):
        logging.error(f"File di configurazione {config_path} non trovato.")
        raise FileNotFoundError(f"{config_path} non trovato.")
    with open(config_path, 'r') as config_file:
        config = json.load(config_file)
    return config

# Funzione per leggere tutti i codici dal file
def read_all_codes(file_path="ean.txt"):
    if not os.path.isfile(file_path):
        logging.error("File ean.txt non trovato.")
        return []
    with open(file_path, "r") as file:
        codes = [line.strip() for line in file if line.strip()]
    return codes

# Funzione per scrivere le statistiche su file
def save_statistics(statistics, file_path):
    try:
        with open(file_path, mode='a', encoding='utf-8') as file:
            file.write(f"Statistica Esecuzione: {datetime.now().strftime('%Y-%m-%d %H:%M:%S')}\n")
            for key, value in statistics.items():
                file.write(f"{key}: {value}\n")
            file.write("\n\n")  # Due righe vuote per separazione
        logging.debug(f"Statistiche salvate su {file_path}")
    except Exception as e:
        logging.error(f"Errore nel salvare le statistiche: {e}")

# Funzione di login
def login(driver, site_url, username, password):
    driver.get(site_url)
    wait = WebDriverWait(driver, 20)
    login_button = wait.until(EC.visibility_of_element_located((By.XPATH, "//span[text()='Accedi']")))
    username_field = driver.find_element(By.ID, "_com_liferay_login_web_portlet_LoginPortlet_login")
    password_field = driver.find_element(By.ID, "_com_liferay_login_web_portlet_LoginPortlet_password")
    username_field.send_keys(username)
    password_field.send_keys(password)
    login_button.click()
    try:
        wait.until(EC.visibility_of_element_located((By.LINK_TEXT, "Ricerca Immagini Prodotto")))
    except TimeoutException:
        logging.error("Login fallito o elemento di conferma non trovato.")
        raise

# Funzione per navigare alla pagina di ricerca immagini prodotto
def navigate_to_search(driver, url_search_page):
    driver.get(url_search_page)

# Funzione per salvare gli errori in EanError.txt
def save_ean_error(download_path, code, message):
    error_file_path = os.path.join(download_path, "EanError.txt")
    try:
        with open(error_file_path, 'a', encoding='utf-8') as f:
            f.write(f"{code};{message}\n")
        logging.debug(f"Errore salvato per il codice {code} in {error_file_path}")
    except Exception as e:
        logging.error(f"Errore scrivendo in EanError.txt: {e}")

# Funzione per rimuovere errori precedenti
def remove_ean_error(download_path, code):
    error_file_path = os.path.join(download_path, "EanError.txt")
    if not os.path.exists(error_file_path):
        return
    try:
        with open(error_file_path, 'r', encoding='utf-8') as f:
            lines = f.readlines()
        with open(error_file_path, 'w', encoding='utf-8') as f:
            for line in lines:
                if not line.startswith(f"{code};"):
                    f.write(line)
        logging.debug(f"Errore rimosso per il codice {code} da {error_file_path}")
    except Exception as e:
        logging.error(f"Errore rimuovendo l'errore per il codice {code}: {e}")

# Funzione per scaricare l'immagine utilizzando requests e i cookie del driver
def download_image(driver, image_url, download_path, code):
    try:
        # Ottieni i cookie dal driver
        cookies = driver.get_cookies()
        s = requests.Session()
        for cookie in cookies:
            s.cookies.set(cookie['name'], cookie['value'])

        # Effettua la richiesta GET per scaricare l'immagine
        response = s.get(image_url, stream=True)
        if response.status_code == 200:
            ext = os.path.splitext(image_url)[1]
            file_name = f"{code}{ext}"
            file_path = os.path.join(download_path, file_name)
            with open(file_path, 'wb') as f:
                for chunk in response.iter_content(1024):
                    f.write(chunk)
            logging.debug(f"Immagine salvata in {file_path}")
            # Rimuovi eventuali errori precedenti per questo codice
            remove_ean_error(download_path, code)
        else:
            logging.error(f"Impossibile scaricare l'immagine per il codice {code}. Status code: {response.status_code}")
            save_ean_error(download_path, code, "Errore nel download dell'immagine")
    except Exception as e:
        logging.error(f"Errore nel download dell'immagine per il codice {code}: {e}")
        save_ean_error(download_path, code, "Errore nel download dell'immagine")

def main():
    # Inizializza le statistiche
    statistics = {
        "Totale Codici Processati": 0,
        "Totale Foto Trovate": 0,
        "Totale Foto Non Trovate": 0,
        "Totale Articoli Non Trovati": 0
    }

    # Carica le configurazioni
    try:
        config = load_config()
        site_url = config.get("SiteUrl")
        url_search_page = config.get("UrlSearchPage")
        username_value = config.get("GoVenditeUserName")
        password_value = config.get("GoVenditePassword")
    except Exception as e:
        logging.critical(f"Impossibile caricare le configurazioni: {e}")
        return

    # Verifica che tutte le configurazioni siano presenti
    if not all([site_url, url_search_page, username_value, password_value]):
        logging.critical("Una o più configurazioni mancanti in AppSettings.json.")
        return

    # Configura il driver di Chrome
    service = Service(
        ChromeDriverManager().install(),
        service_log_path=os.devnull,
        stdout=subprocess.DEVNULL,
        stderr=subprocess.DEVNULL
    )
    options = webdriver.ChromeOptions()

    # Crea la cartella di download con il nome specificato
    download_folder_name = datetime.now().strftime("%Y%m%d%H%M%S") + "_Download"
    download_path = os.path.join(os.getcwd(), download_folder_name)
    if not os.path.exists(download_path):
        os.makedirs(download_path)

    prefs = {
        "download.default_directory": download_path,
        "download.prompt_for_download": False,
        "download.directory_upgrade": True,
        "safebrowsing.enabled": True
    }
    options.add_experimental_option("prefs", prefs)
    options.add_argument('--log-level=3')
    options.add_argument('--silent')
    options.add_argument('--disable-logging')
    options.add_argument('--enable-logging=false')
    options.add_argument('--v=0')
    options.add_argument('--headless')
    options.add_argument('--disable-gpu')
    options.add_argument('--no-sandbox')
    options.add_argument('--disable-dev-shm-usage')
    options.add_argument('--window-size=1920,1080')
    options.add_argument('--disable-extensions')
    options.add_argument('--disable-infobars')

    # Definisci i codici ANSI per i colori
    FUCHSIA = '\033[95m'
    CYAN = '\033[36m'
    GREEN = '\033[32m'
    YELLOW = '\033[33m'
    RED = '\033[31m'
    ENDC = '\033[0m'

    with webdriver.Chrome(service=service, options=options) as driver:
        logging.info("Browser avviato in modalità headless con successo.")

        try:
            # Login
            login(driver, site_url, username_value, password_value)

            # Naviga alla pagina di ricerca
            navigate_to_search(driver, url_search_page)

            # Leggi tutti i codici
            all_codes = read_all_codes()
            total_codes = len(all_codes)
            if total_codes == 0:
                logging.warning("Nessun codice trovato nel file ean.txt.")
                return

            # Inizializza la barra di avanzamento
            with tqdm(total=total_codes, desc="", unit="codice") as pbar:
                for code in all_codes:
                    statistics["Totale Codici Processati"] += 1
                    # Mostra il codice in elaborazione
                    tqdm.write(f"{CYAN}Processing code: {code}{ENDC}")

                    try:
                        # Blocco try-except interno per ogni codice
                        # Trova la casella di ricerca
                        search_box = WebDriverWait(driver, 10).until(
                            EC.visibility_of_element_located((By.ID, "_com_gtt_articles_web_search_ProductImagesServicesWebSearchPortlet_keywords"))
                        )

                        # Inserisci il codice e avvia la ricerca
                        search_box.clear()
                        search_box.send_keys(code)
                        logging.debug(f"Inserito il codice '{code}' nella casella di ricerca.")

                        # Clicca sul pulsante di ricerca
                        search_button = driver.find_element(By.CLASS_NAME, "btn-default")
                        search_button.click()
                        logging.debug("Cliccato sul pulsante 'Ricerca'.")

                        # Attendi che il risultato sia caricato
                        result_card = WebDriverWait(driver, 10).until(
                            EC.presence_of_element_located((By.XPATH, "//div[@class='card']"))
                        )
                        logging.debug("Result card trovata.")

                        # Analizza il risultato
                        # Caso 1: Articolo non trovato
                        not_found_spans = result_card.find_elements(By.XPATH, ".//span[contains(text(),'Non sono stati trovati articoli')]")
                        if not_found_spans:
                            statistics["Totale Articoli Non Trovati"] += 1
                            save_ean_error(download_path, code, "Articolo non trovato")
                            tqdm.write(f"{RED}Code {code}: Article not found.{ENDC}")
                            pbar.update(1)
                            continue

                        # Caso 3: Articolo trovato ma senza foto
                        no_images_spans = result_card.find_elements(By.XPATH, ".//span[contains(text(),'Non sono state trovate immagini')]")
                        if no_images_spans:
                            statistics["Totale Foto Non Trovate"] += 1
                            save_ean_error(download_path, code, "Trovato senza foto")
                            tqdm.write(f"{YELLOW}Code {code}: Article found but no images available.{ENDC}")
                            pbar.update(1)
                            continue

                        # Caso 2: Articolo trovato con foto
                        # Il sito potrebbe avere i link alle immagini commentati, quindi dobbiamo estrarre il contenuto dei commenti
                        page_source = result_card.get_attribute('innerHTML')
                        soup = BeautifulSoup(page_source, 'html.parser')
                        comments = soup.find_all(string=lambda text: isinstance(text, Comment))
                        image_links = []
                        for comment in comments:
                            comment_soup = BeautifulSoup(comment, 'html.parser')
                            links = comment_soup.find_all('a', href=True)
                            for link in links:
                                href = link['href']
                                if any(ext in href.lower() for ext in ['.jpg', '.jpeg', '.png']):
                                    image_links.append(href)
                        if image_links:
                            for image_url in image_links:
                                download_image(driver, image_url, download_path, code)
                            statistics["Totale Foto Trovate"] += 1
                            tqdm.write(f"{GREEN}Code {code}: Image downloaded successfully.{ENDC}")
                        else:
                            # Nessun link immagine trovato
                            statistics["Totale Foto Non Trovate"] += 1
                            save_ean_error(download_path, code, "Trovato senza foto")
                            tqdm.write(f"{YELLOW}Code {code}: Article found but no images available.{ENDC}")

                    except Exception as e:
                        # Gestisci qualsiasi eccezione e stampa un messaggio di errore
                        logging.error(f"Errore durante l'elaborazione del codice {code}: {e}")
                        statistics["Totale Articoli Non Trovati"] += 1
                        save_ean_error(download_path, code, "Errore nell'elaborazione")
                        tqdm.write(f"{RED}Code {code}: Error occurred during processing.{ENDC}")
                    finally:
                        # Aggiorna la barra di avanzamento
                        pbar.update(1)

        except Exception as e:
            logging.error(f"Si è verificato un errore: {e}")
        finally:
            # Salva le statistiche su file
            stats_file_path = os.path.join(download_path, "statistiche.txt")
            save_statistics(statistics, stats_file_path)

            # Verifica se il file delle statistiche esiste
            if os.path.isfile(stats_file_path):
                logging.info(f"File Statistiche generato correttamente: {stats_file_path}")
            else:
                logging.error(f"File Statistiche non è stato generato correttamente: {stats_file_path}")

            logging.info("Operazioni completate.")

if __name__ == "__main__":
    main()
