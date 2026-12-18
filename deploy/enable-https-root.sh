#!/bin/bash
# One-time root setup for MDBG Point HTTPS. Run via pkexec/sudo.
set -euo pipefail
export DEBIAN_FRONTEND=noninteractive

a2enmod ssl headers socache_shmcb proxy proxy_http >/dev/null

install -d -m 755 /etc/ssl/mdbg-point
install -m 644 /home/mdbg/.acme.sh/175.139.242.50_ecc/fullchain.cer /etc/ssl/mdbg-point/fullchain.pem
install -m 600 /home/mdbg/.acme.sh/175.139.242.50_ecc/175.139.242.50.key /etc/ssl/mdbg-point/privkey.pem
chown root:root /etc/ssl/mdbg-point/fullchain.pem /etc/ssl/mdbg-point/privkey.pem

install -m 644 /var/www/html/mdbg_point/deploy/apache-ssl.conf /etc/apache2/sites-available/mdbg-ssl.conf
install -m 755 /var/www/html/mdbg_point/deploy/ssl-reload.sh /usr/local/sbin/mdbg-point-ssl-reload

cat > /etc/sudoers.d/mdbg-point-ssl <<'EOF'
mdbg ALL=(root) NOPASSWD: /usr/local/sbin/mdbg-point-ssl-reload
EOF
chmod 440 /etc/sudoers.d/mdbg-point-ssl
visudo -cf /etc/sudoers.d/mdbg-point-ssl

a2ensite mdbg-ssl >/dev/null
apache2ctl configtest
systemctl reload apache2

HT=/var/www/html/mdbg_point/.htaccess
if ! grep -q 'Force HTTPS for MDBG Point' "$HT"; then
  python3 - <<'PY'
from pathlib import Path
p = Path("/var/www/html/mdbg_point/.htaccess")
text = p.read_text()
needle = "  RewriteEngine On\n  RewriteBase /mdbg_point/\n"
insert = needle + """
  # Force HTTPS for MDBG Point (public IP) so Chrome can install the PWA.
  RewriteCond %{HTTPS} !=on
  RewriteCond %{HTTP_HOST} ^175\\.139\\.242\\.50$ [NC]
  RewriteRule ^ https://175.139.242.50%{REQUEST_URI} [R=301,L]
"""
if needle in text:
    p.write_text(text.replace(needle, insert, 1))
PY
fi
echo OK
