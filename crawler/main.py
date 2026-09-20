from fastapi import FastAPI, BackgroundTasks
import uvicorn

# در اینجا فایل یا تابع کرالر خودتان را ایمپورت کنید
# from my_divar_crawler import start_scraping 

app = FastAPI(title="Divar Crawler API")

@app.get("/")
def read_root():
    return {"status": "Crawler API is running"}

@app.post("/api/crawl/start")
def start_crawler(background_tasks: BackgroundTasks):
    # اجرای کرالر در پس‌زمینه تا API منتظر نماند و سریع جواب بدهد
    # background_tasks.add_task(start_scraping)
    return {"message": "Crawler started successfully in the background."}

# اگر نیاز دارید دیتایی به کرالر پاس بدهید (مثل کلمه کلیدی) می‌توانید مدل‌های pydantic بسازید

