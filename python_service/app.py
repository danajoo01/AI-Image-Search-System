from fastapi import FastAPI, UploadFile, File
from ai_model import ImageSearchEngine
import os, shutil

app = FastAPI()

# Path ke folder dataset Laravel
engine = ImageSearchEngine("../storage/app/public/images")

@app.post("/api/search")
async def search_image(image: UploadFile = File(...)):
    temp_path = f"temp_{image.filename}"
    with open(temp_path, "wb") as buffer:
        shutil.copyfileobj(image.file, buffer)

    results = engine.search_similar(temp_path)
    os.remove(temp_path)

    return {"results": results}
