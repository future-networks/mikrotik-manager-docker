# MikroTik Hotspot Manager

A Docker container for MikroTik hotspot management based on MIKHMON V3.

## Features
- MikroTik RouterOS API integration
- User management and monitoring
- Voucher generation system
- Responsive web interface

## Quick Start

```bash
# Build the image
docker build -t mikrotik-manager:latest .

# Run the container
docker run -d -p 8080:80 --name mikrotik-app mikrotik-manager:latest

# Access the application
http://localhost:8080