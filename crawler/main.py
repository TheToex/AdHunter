import sys
import os
from fastapi import FastAPI, BackgroundTasks
from pydantic import BaseModel

# Add Divar_Crawler to path so we can import it
sys.path.append(os.path.join(os.path.dirname(__file__), "Divar_Crawler"))
from Divar_Crawler.main import run as run_divar

app = FastAPI(title="Crawler API")

class CrawlRequest(BaseModel):
    platform: str
    keyword: str
    max_pages: int = 5

@app.get("/")
def read_root():
    return {"status": "Crawler API is running"}

def background_crawl_task(platform: str, keyword: str, max_pages: int):
    if platform == "divar":
        try:
            run_divar(keyword, max_pages)
        except Exception as e:
            print(f"Crawler error: {e}")

@app.post("/api/crawl/start")
def start_crawler(req: CrawlRequest, background_tasks: BackgroundTasks):
    background_tasks.add_task(background_crawl_task, req.platform, req.keyword, req.max_pages)
    return {"message": f"Crawler started in the background for {req.keyword} on {req.platform} (Max Pages: {req.max_pages})"}

