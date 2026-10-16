#!/usr/bin/env bash
# cleanup_redundant.sh – safely removes files/directories that are usually not needed for a Laravel web app.
# Run from the project root (Capstone-SIMPEG-Pipeline). It will:
#   • Delete OS/editor artefacts (.DS_Store, .editorconfig, .vscode)
#   • Remove Node and Composer vendor folders (re‑installable)
#   • Delete optional documentation files
#   • Delete known one‑off SQL seed script
#   • Attempt to delete Blade view files that appear unused after a grep check.

set -euo pipefail

# Change to directory where this script lives (project root)
cd "$(dirname "${BASH_SOURCE[0]}")"

echo "🧹 Starting cleanup in $(pwd)"

# 1️⃣ OS / editor artefacts
for item in .DS_Store .editorconfig .vscode; do
  if [ -e "$item" ]; then
    echo "Removing $item"
    rm -rf "$item"
  fi
done

# 2️⃣ Dependency folders – can be regenerated
if [ -d "node_modules" ]; then
  echo "Removing node_modules (will reinstall via npm)"
  rm -rf node_modules
fi
if [ -d "vendor" ]; then
  echo "Removing vendor (will reinstall via composer)"
  rm -rf vendor
fi

# 3️⃣ Optional docs – comment out if you wish to keep them
for doc in README.md PROJECT_DOCUMENTATION.md TECHNICAL_DOCUMENTATION.md; do
  if [ -f "$doc" ]; then
    echo "Removing documentation file $doc"
    rm -f "$doc"
  fi
done

# 4️⃣ One‑off SQL seed script
if [ -f "reload_skp.sql" ]; then
  echo "Removing reload_skp.sql"
  rm -f reload_skp.sql
fi

# 5️⃣ Potentially unused Blade view files – only delete if not referenced in PHP code.
blade_files=(
  "resources/views/pegawai/top_pensiun.blade.php"
  "resources/views/halaman_depan.blade.php"
  "resources/views/performance_skp.blade.php"
)
for blade in "${blade_files[@]}"; do
  if [ -f "$blade" ]; then
    base=$(basename "$blade" .blade.php)
    if grep -R "${base}" app/ --exclude-dir=vendor --exclude-dir=node_modules > /dev/null 2>&1; then
      echo "⚠️ Skipping $blade – appears referenced in code."
    else
      echo "Removing unused Blade view $blade"
      rm -f "$blade"
    fi
  fi
done

# 6️⃣ Re‑install dependencies (optional – uncomment if you want the script to do it automatically)
# echo "Re‑installing Composer dependencies..."
# composer install --no-interaction
# echo "Re‑installing NPM dependencies..."
# npm ci

echo "✅ Cleanup complete."
