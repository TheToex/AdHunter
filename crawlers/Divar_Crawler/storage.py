import json
import os
from typing import Iterable
import mysql.connector

from models import Listing

def save_to_mysql(listings: Iterable[Listing], topic: str, platform: str) -> None:
    data = [listing.__dict__ for listing in listings]
    json_data = json.dumps(data, ensure_ascii=False)
    item_count = len(listings)
    
    # Connect to MySQL container (hostname: mysql, user: adhunter_user, pass: adhunter_password, db: adhunter_db)
    try:
        conn = mysql.connector.connect(
            host="mysql",
            user="adhunter_user",
            password="adhunter_password",
            database="adhunter_db",
            charset="utf8mb4",
            use_unicode=True
        )
        conn.set_charset_collation("utf8mb4")
        cursor = conn.cursor()
        
        sql = "INSERT INTO crawls (platform, topic, item_count, data_json) VALUES (%s, %s, %s, %s)"
        val = (platform, topic, item_count, json_data)
        
        cursor.execute(sql, val)
        conn.commit()
        
        cursor.close()
        conn.close()
    except Exception as e:
        print(f"Failed to save to database: {e}")

