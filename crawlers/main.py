import sys
import os
import subprocess
import json
from fastapi import FastAPI, BackgroundTasks
from pydantic import BaseModel

app = FastAPI(title="Crawler API")

class CrawlRequest(BaseModel):
    city_id: int = 1
    city_name: str = "تهران"
    platform: str
    keyword: str
    max_pages: int = 5
    task_id: str = None
    delay: float = None

@app.get("/")
def read_root():
    return {"status": "Crawler API is running"}

def background_crawl_task(platform: str, keyword: str, max_pages: int, task_id: str, city_id: int = 1, city_name: str = "تهران", delay: float = None):
    crawler_dirs = {
        "divar": "Divar_Crawler",
        "sheypoor": "Sheypoor_Crawler"
    }

    crawler_folder = crawler_dirs.get(platform.lower())
    tasks_dir = os.path.join(os.path.dirname(__file__), "tasks")
    os.makedirs(tasks_dir, exist_ok=True)
    log_file = os.path.join(tasks_dir, f"{task_id}.log") if task_id else None

    if not crawler_folder:
        if log_file:
            with open(log_file, "a", encoding="utf-8") as f:
                f.write(f"Unsupported crawler platform: {platform}\n[System] Crawling failed!\n")
        return

    crawler_path = os.path.join(os.path.dirname(__file__), crawler_folder)
    code = (
        f"import main\n"
        f"main.run({json.dumps(keyword)}, {int(max_pages)}, {json.dumps(task_id)}, {int(city_id)}, {json.dumps(city_name)}, {repr(delay)})\n"
    )

    try:
        proc = subprocess.Popen(
            [sys.executable, "-c", code],
            cwd=crawler_path,
            stdout=subprocess.PIPE,
            stderr=subprocess.STDOUT,
            text=True,
            encoding="utf-8"
        )
        stdout, _ = proc.communicate()
        if proc.returncode != 0 and log_file:
            with open(log_file, "a", encoding="utf-8") as f:
                f.write(f"\n[System] Crawler process exited with error code {proc.returncode}:\n{stdout}\n[System] Crawling failed!\n")
    except Exception as e:
        if log_file:
            with open(log_file, "a", encoding="utf-8") as f:
                f.write(f"\n[System] Crawler execution error: {e}\n[System] Crawling failed!\n")

@app.post("/api/crawl/start")
def start_crawler(req: CrawlRequest, background_tasks: BackgroundTasks):
    import uuid
    tid = req.task_id or str(uuid.uuid4())
    background_tasks.add_task(background_crawl_task, req.platform, req.keyword, req.max_pages, tid, req.city_id, req.city_name, req.delay)
    return {"message": "Started", "task_id": tid}
