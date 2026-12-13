#!/usr/bin/env bash
set -e

PROJETO_DIR="/var/www/meusistema"
DOMINIO="meusistema.local"
ALIAS="www.meusistema.local"
CONF_APACHE="/etc/apache2/sites-available/meusistema.conf"
DB_USER="appuser"
DB_PASS="Vivi@789"
DB_NAME="meusistema_db"

echo "=== [1/4] Garantindo serviços de banco e PHP ==="
if systemctl list-unit-files | grep -q "^mariadb.service"; then
  sudo systemctl enable --now mariadb
  DB_CMD="sudo mariadb"
else
  sudo systemctl enable --now mysql
  DB_CMD="sudo mysql"
fi

echo "=== [2/4] Criando banco, tabela e usuário ==="
$DB_CMD <<SQL
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON ${DB_NAME}.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL
$DB_CMD < "${PROJETO_DIR}/banco.sql"

echo "=== [3/4] Ajustando permissões em ${PROJETO_DIR} ==="
sudo chown -R www-data:www-data "${PROJETO_DIR}"
sudo chmod -R 755 "${PROJETO_DIR}"

echo "=== [4/4] Configurando VirtualHost e reiniciando Apache ==="
sudo tee "$CONF_APACHE" >/dev/null <<EOF
<VirtualHost *:80>
    ServerName ${DOMINIO}
    ServerAlias ${ALIAS}
    DocumentRoot ${PROJETO_DIR}

    <Directory ${PROJETO_DIR}>
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog \${APACHE_LOG_DIR}/meusistema_error.log
    CustomLog \${APACHE_LOG_DIR}/meusistema_access.log combined
</VirtualHost>
EOF

if ! grep -q "meusistema.local" /etc/hosts; then
  echo "127.0.0.1 ${DOMINIO} ${ALIAS}" | sudo tee -a /etc/hosts >/dev/null
fi

sudo a2enmod rewrite >/dev/null 2>&1 || true
sudo a2dissite 000-default.conf >/dev/null 2>&1 || true
sudo a2ensite meusistema.conf >/dev/null 2>&1
sudo apache2ctl configtest
sudo systemctl restart apache2

echo ""
echo "PRONTO! Acesse: http://${ALIAS}"