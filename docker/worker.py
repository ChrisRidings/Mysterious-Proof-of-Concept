from fastapi import FastAPI, BackgroundTasks, Request
import time
import socket
import requests

app = FastAPI()

# background function
def process_job(sleep_seconds, callback_url: str, token: str):
    container_id = socket.gethostname()
    print(f"[{container_id}] Starting job {token} for {sleep_seconds}s")

    try:
        # Validate sleep_seconds is a number
        if not isinstance(sleep_seconds, (int, float)):
            raise ValueError(f"sleep_seconds must be a number, got {type(sleep_seconds).__name__}: {sleep_seconds}")

        # CPU-intensive work to trigger HPA scaling
        # Run calculations in chunks to allow interruption
        start_time = time.time()
        while time.time() - start_time < sleep_seconds:
            # Burn CPU for 0.1 seconds at a time
            cpu_start = time.time()
            while time.time() - cpu_start < 0.1:
                _ = sum(i * i for i in range(10000))

        result = {
            "token": token,
            "container_id": container_id,
            "message": "Job completed",
            "sleep_seconds": sleep_seconds
        }
        print(f"[{container_id}] Job {token} completed successfully")

    except Exception as e:
        # Job failed - send error result
        print(f"[{container_id}] Job {token} failed: {e}")
        result = {
            "token": token,
            "container_id": container_id,
            "message": "Job failed",
            "error": str(e)
        }

    # Send callback (success or failure)
    try:
        response = requests.post(callback_url, json=result, timeout=10)
        print(f"[{container_id}] Callback sent: {response.status_code}")
    except Exception as e:
        print(f"[{container_id}] Failed to send callback: {e}")

@app.post("/run-job")
async def run_job(request: Request, background_tasks: BackgroundTasks):
    try:
        # Get the raw JSON payload
        data = await request.json()

        print(f"[DEBUG] Received data: {data}")

        token = data.get('token')
        payload = data.get('payload', {})

        print(f"[DEBUG] Token: {token}, Payload keys: {list(payload.keys())}")

        # Extract callback URL and sleep seconds from payload
        callback_url = payload.get('data', {}).get('callback_url', '')
        sleep_seconds = payload.get('data', {}).get('sleep_seconds', 5)

        print(f"[DEBUG] callback_url: {callback_url}, sleep_seconds: {sleep_seconds}")

        # schedule the background task
        background_tasks.add_task(
            process_job, sleep_seconds, callback_url, token
        )
        return {"status": "job accepted", "token": token}
    except Exception as e:
        print(f"[ERROR] Exception in run_job: {e}")
        import traceback
        traceback.print_exc()
        raise

@app.get("/health")
async def health():
    return {"status": "healthy"}
