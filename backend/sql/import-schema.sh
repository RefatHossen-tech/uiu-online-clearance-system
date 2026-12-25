#!/bin/bash
# Loads backend/sql/schema.sql into the uiu_clearance database.
# Usage: bash backend/sql/import-schema.sh
set -e
DIR="$(cd "$(dirname "$0")" && pwd)"
mysql -u uiu_app -p uiu_clearance < "$DIR/schema.sql"
echo "Schema imported successfully."
