#!/bin/bash
# Copy renewed Let's Encrypt IP cert into Apache and reload.
set -euo pipefail
SRC="/home/mdbg/.acme.sh/175.139.242.50_ecc"
DST="/etc/ssl/mdbg-point"
install -d -m 755 "$DST"
install -m 644 "$SRC/fullchain.cer" "$DST/fullchain.pem"
install -m 600 "$SRC/175.139.242.50.key" "$DST/privkey.pem"
apache2ctl configtest
systemctl reload apache2
