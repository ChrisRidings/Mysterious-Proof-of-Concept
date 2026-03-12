@echo off
echo Building python-worker Docker image...
docker build -t python-worker:latest .
echo.
echo Build complete! Image: python-worker:latest
echo.
echo To run locally:
echo   run.bat
echo.
echo To deploy to Kubernetes:
echo   cd ..\k8s
echo   kubectl apply -f worker-deployment.yaml
echo   kubectl apply -f worker-hpa.yaml
