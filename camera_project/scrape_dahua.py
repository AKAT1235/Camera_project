# scrape_dahua.py
from selenium import webdriver
from selenium.webdriver.chrome.service import Service
from selenium.webdriver.chrome.options import Options
from selenium.webdriver.common.by import By
import sqlite3
import time
import random

# --- DB Setup ---
conn = sqlite3.connect("dahua.db")
c = conn.cursor()

c.execute('''
CREATE TABLE IF NOT EXISTS cameras (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT,
    model TEXT,
    mp REAL,
    resolution TEXT,
    indoor_outdoor TEXT,
    price REAL DEFAULT 0
)
''')

c.execute('''
CREATE TABLE IF NOT EXISTS dvrs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT,
    model TEXT,
    type TEXT,
    channels INTEGER,
    mp_per_channel REAL,
    storage TEXT,
    price REAL DEFAULT 0
)
''')
conn.commit()

# --- Selenium Setup ---
options = Options()
options.add_argument("--headless")
options.add_argument("--disable-gpu")

# Use Service to specify chromedriver path (Selenium 4+)
service = Service(r"C:\Users\Mr Ali\Documents\chromedriver-win64\chromedriver.exe")
driver = webdriver.Chrome(service=service, options=options)

# --- Scrape Cameras ---
def scrape_cameras():
    url = "https://www.dahuasecurity.com/products/network-cameras"
    driver.get(url)
    time.sleep(5)  # wait for JS to load

    cameras = driver.find_elements(By.CSS_SELECTOR, ".product-item")
    for item in cameras:
        try:
            name = item.find_element(By.CSS_SELECTOR, ".product-title").text
            model = item.find_element(By.CSS_SELECTOR, ".product-model").text
            mp_text = item.find_element(By.CSS_SELECTOR, ".product-mp").text
            mp = float(mp_text.replace("MP","").strip())
            resolution = item.find_element(By.CSS_SELECTOR, ".product-resolution").text
            indoor_outdoor = item.find_element(By.CSS_SELECTOR, ".product-location").text
            price = round(random.uniform(50, 200), 2)  # placeholder price

            c.execute('INSERT INTO cameras (name, model, mp, resolution, indoor_outdoor, price) VALUES (?,?,?,?,?,?)',
                      (name, model, mp, resolution, indoor_outdoor, price))
        except Exception as e:
            print("Skipping camera:", e)
    conn.commit()
    print(f"Saved {len(cameras)} cameras to DB")

# --- Scrape DVRs/NVRs ---
def scrape_dvrs():
    url = "https://www.dahuasecurity.com/products/recording-devices"
    driver.get(url)
    time.sleep(5)

    dvrs = driver.find_elements(By.CSS_SELECTOR, ".product-item")
    for item in dvrs:
        try:
            name = item.find_element(By.CSS_SELECTOR, ".product-title").text
            model = item.find_element(By.CSS_SELECTOR, ".product-model").text
            type_ = item.find_element(By.CSS_SELECTOR, ".product-type").text
            channels = int(item.find_element(By.CSS_SELECTOR, ".product-channels").text)
            mp_text = item.find_element(By.CSS_SELECTOR, ".product-mp").text
            mp_per_channel = float(mp_text.replace("MP","").strip())
            storage = item.find_element(By.CSS_SELECTOR, ".product-storage").text
            price = round(random.uniform(100, 300), 2)  # placeholder price

            c.execute('INSERT INTO dvrs (name, model, type, channels, mp_per_channel, storage, price) VALUES (?,?,?,?,?,?,?,?)',
                      (name, model, type_, channels, mp_per_channel, storage, price))
        except Exception as e:
            print("Skipping DVR:", e)
    conn.commit()
    print(f"Saved {len(dvrs)} DVRs to DB")

# --- Main ---
if __name__ == "__main__":
    scrape_cameras()
    scrape_dvrs()
    driver.quit()
    conn.close()
    print("Scraping completed and stored in dahua.db")
