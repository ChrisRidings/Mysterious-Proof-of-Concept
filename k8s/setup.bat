@echo off
echo ==========================================
echo Kubernetes Setup for ExternalJobPackage
echo ==========================================
echo.

REM Check if kubectl is available
kubectl version --client >nul 2>&1
if errorlevel 1 (
    echo ERROR: kubectl not found. Please install kubectl.
    exit /b 1
)

echo Step 1: Building worker image...
cd ..\docker
call build.bat
if errorlevel 1 (
    echo ERROR: Failed to build worker image
    exit /b 1
)
cd ..\k8s

echo.
echo Step 2: Installing Metrics Server...
kubectl apply -f metrics-server.yaml
echo Waiting for Metrics Server to be ready...
:wait_metrics
kubectl get pods -n kube-system | findstr metrics-server | findstr Running >nul
if errorlevel 1 (
    timeout /t 2 /nobreak >nul
    goto wait_metrics
)
echo Metrics Server is ready!

echo.
echo Step 3: Deploying workers...
kubectl apply -f worker-deployment.yaml

echo.
echo Step 4: Configuring autoscaling...
kubectl apply -f worker-hpa.yaml

echo.
echo Step 5: Waiting for deployment to be ready...
kubectl wait --for=condition=available --timeout=60s deployment/worker-deployment

echo.
echo ==========================================
echo Setup complete!
echo ==========================================
echo.
echo Worker URL: http://localhost:30080
echo.
echo Useful commands:
echo   kubectl get pods                    - See running pods
echo   kubectl get hpa worker-hpa          - See autoscaling status
echo   kubectl get hpa worker-hpa --watch  - Watch scaling in real-time
echo   kubectl logs -l app=worker -f       - View worker logs
echo   kubectl top pods                    - See CPU usage
echo.
echo Next steps:
echo   1. Start Laravel: cd ..\example\laravel ^&^& php artisan serve --port=8080
echo   2. Start queue processor: php artisan jobs:process --max=2
echo   3. Open http://localhost:8080 and submit jobs
echo.
