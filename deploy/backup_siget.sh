#!/bin/bash
FECHA=$(date +"%Y%m%d_%H%M%S")
DESTINO="/var/backups/siget"
ARCHIVO="$DESTINO/siget_backup_$FECHA.sql"

mysqldump -u siget_user -p'TU_PASSWORD_MYSQL' --no-tablespaces siget_db > "$ARCHIVO"

if [ $? -eq 0 ]; then
    gzip "$ARCHIVO"
    echo "[$(date)] Respaldo exitoso: $ARCHIVO.gz" >> "$DESTINO/backup.log"
else
    echo "[$(date)] ERROR en el respaldo" >> "$DESTINO/backup.log"
fi
