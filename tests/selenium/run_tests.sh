#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
export HALFWAY2_URL="${HALFWAY2_URL:-http://127.0.0.1:5173}"
export HEADLESS="${HEADLESS:-1}"

echo "Executando suite Selenium WebDriver contra ${HALFWAY2_URL}..."
python3 "${ROOT_DIR}/tests/selenium/test_halfway2.py"
