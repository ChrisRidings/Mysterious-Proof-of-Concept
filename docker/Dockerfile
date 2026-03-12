FROM python:3.11-slim
RUN pip install fastapi uvicorn requests
COPY worker.py /worker.py
CMD ["uvicorn", "worker:app", "--host", "0.0.0.0", "--port", "8000"]