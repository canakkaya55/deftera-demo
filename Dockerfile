FROM php:8.2-cli

# PDO SQLite + GD (fatura PDF/görsel üretimi için)
RUN apt-get update \
 && apt-get install -y --no-install-recommends libsqlite3-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install pdo pdo_sqlite gd \
 && rm -rf /var/lib/apt/lists/*

WORKDIR /app
COPY . /app

# Yazılabilir klasörler (SQLite + log + e-belge). Veritabanı ilk açılışta otomatik kurulur.
RUN mkdir -p storage/logs storage/ebelge storage/ebelge/inbox storage/ebelge/outbox \
 && chmod -R 0777 storage

# Render $PORT verir. NOT: PHP_CLI_SERVER_WORKERS (deneysel çoklu-worker) statik
# dosyalarda rastgele "canceled" hatası verdiği için kullanılmıyor (tek worker güvenli).
ENV PORT=10000

EXPOSE 10000
CMD ["sh","-c","php -d memory_limit=256M -S 0.0.0.0:${PORT} -t public public/index.php"]
