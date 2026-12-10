from fastapi import FastAPI
app = FastAPI()
@app.get("/health")
def health(): return {"status":"ok"}
@app.post("/rag")
def rag(payload: dict):
    return {"answer":"", "sources":[]}
