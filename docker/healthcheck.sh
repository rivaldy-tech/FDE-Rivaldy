#!/usr/bin/env bash
set -euo pipefail

# Check /up (Laravel 11/12 native health endpoint) or fallback /health
if curl -fsS --max-time 3 http://127.0.0.1:8080/up >/dev/null 2>&1; then
    exit 0
fi

if curl -fsS --max-time 3 http://127.0.0.1:8080/health >/dev/null 2>&1; then
    exit 0
fi

exit 1
