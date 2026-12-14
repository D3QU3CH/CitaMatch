FROM php:8.3-apache

# Extensiones PHP necesarias:
#   pdo_mysql + mysqli -> conexión a MySQL
#   curl               -> APIs externas (PurgoMalum, Face++, Brevo, Microlink)
#   mbstring           -> funciones mb_* usadas en el código
#   gd                 -> análisis de las fotos de los retos
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libcurl4-openssl-dev \
        libonig-dev \
        libpng-dev \
        libjpeg-dev \
        libwebp-dev \
        libfreetype6-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
    && docker-php-ext-install pdo_mysql mysqli curl mbstring gd \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY . /var/www/html

# Apache sirve desde Publico/ (DocumentRoot + AllowOverride All).
# El entrypoint ajusta Listen/ports para que Apache escuche en $PORT (Render).
COPY docker-entrypoint.sh /usr/local/bin/
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

ENV PORT=80
EXPOSE 80

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
