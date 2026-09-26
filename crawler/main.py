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
    task_id: str = None

@app.get("/")
def read_root():
    return {"status": "Crawler API is running"}

def background_crawl_task(platform: str, keyword: str, max_pages: int, task_id: str):
    if platform == "divar":
        try:
            run_divar(keyword, max_pages, task_id)
        except Exception as e:
            if task_id:
                log_file = os.path.join(os.path.dirname(__file__), "tasks", f"{task_id}.log")
                with open(log_file, "a", encoding="utf-8") as f:
                    f.write(f"Crawler error: {e}\n[System] Crawling failed!\n")

@app.post("/api/crawl/start")
def start_crawler(req: CrawlRequest, background_tasks: BackgroundTasks):
    import uuid
    tid = req.task_id or str(uuid.uuid4())
    background_tasks.add_task(background_crawl_task, req.platform, req.keyword, req.max_pages, tid)
    return {"message": "Started", "task_id": tid}
