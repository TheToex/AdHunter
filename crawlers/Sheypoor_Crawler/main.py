import logging
import sys
import os

from config import MAX_PAGES_PER_SITE
from scrapers.sheypoor import SheypoorScraper
from storage import save_to_mysql
from auth.get_token import load_token

def setup_root_logger(task_id: str):
    root = logging.getLogger()
    root.setLevel(logging.INFO)
    
    # Remove existing handlers to avoid duplicates
    root.handlers = []
    
    formatter = logging.Formatter("> [%(levelname)s] %(message)s")
    
    ch = logging.StreamHandler(sys.stdout)
    ch.setFormatter(formatter)
    root.addHandler(ch)
    
    if task_id:
        log_file = os.path.join(os.path.dirname(os.path.dirname(__file__)), "tasks", f"{task_id}.log")
        fh = logging.FileHandler(log_file, mode='w', encoding='utf-8')
        fh.setFormatter(formatter)
        root.addHandler(fh)
        
    return root

def enrich_with_phone_numbers(scraper, listings):
    total = len(listings)
    i = 0
    while i < total:
        listing = listings[i]
        phone = scraper.fetch_phone_number(listing)
        if phone == "EXPIRED":
            logging.error("Sheypoor token expired or missing! Please update your session token in the Web Panel settings.")
            break
        
        listing.phone = phone
        i += 1
        logging.info("Phone lookup %d/%d done.", i, total)
        scraper.sleep_between_requests()

def run(topic: str, max_pages: int, task_id: str = None, city_id: int = 0, city_name: str = "کل ایران", delay: float = None):
    setup_root_logger(task_id)
    
    scraper = SheypoorScraper(city_id=city_id, city_name=city_name)
    if delay is not None:
        try:
            scraper.custom_delay = float(delay)
        except (ValueError, TypeError):
            pass

    current_delay = scraper._get_dynamic_delay()
    logging.info(f"Starting Sheypoor crawler for keyword: {topic} | City: {city_name} (Pages: {max_pages}) | Delay: {current_delay}s")
    
    token = load_token()
    if not token:
        logging.warning("No saved Sheypoor token found. Proceeding without authorization token.")
    else:
        scraper.update_token(token)

    try:
        listings = scraper.search(topic, max_pages=max_pages)
    except Exception as exc:
        logging.error("Sheypoor crawl failed: %s", exc)
        listings = []
        
    logging.info("Found %d listings total on Sheypoor.", len(listings))

    if listings:
        logging.info(f"Fetching details & phone numbers for each listing... (This takes {current_delay}s per item)")
        enrich_with_phone_numbers(scraper, listings)

    if not listings:
        logging.warning("No Sheypoor listings found.")
        if task_id:
            logging.info("[System] Crawling finished with no results!")
        return

    save_to_mysql(listings, topic, "sheypoor")
    logging.info("Saved %d items to MySQL database successfully.", len(listings))
    if task_id:
        logging.info("[System] Crawling finished successfully!")

if __name__ == "__main__":
    run("لپ تاپ", 1)
