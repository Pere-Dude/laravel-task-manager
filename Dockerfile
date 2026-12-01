FROM php:8.4-fpm

ARG INSTALL_XDEBUG=false

WORKDIR /var/www/html

# --- Системные пакеты ---
RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        curl \
        zip \
        unzip \
        libzip-dev \
        libicu-dev \
        libonig-dev \
        libpng-dev \
        libjpeg-dev \
        libfreetype6-dev \
    && rm -rf /var/lib/apt/lists/*

# --- PHP расширения ---
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        gd \
        intl \
        opcache \
        pcntl \
        pdo_mysql \
        zip

# --- Redis (phpredis) ---
RUN pecl install redis \
    && docker-php-ext-enable redis

# --- Xdebug (опционально) ---
RUN if [ "$INSTALL_XDEBUG" = "true" ]; then \
        pecl install xdebug \
        && docker-php-ext-enable xdebug \
        && printf '%s\n' \
            'xdebug.mode=develop,debug' \
            'xdebug.start_with_request=yes' \
            'xdebug.client_host=host.docker.internal' \
            'xdebug.client_port=9003' \
            'xdebug.idekey=VSCODE' \
            'xdebug.log_level=0' \
            > /usr/local/etc/php/conf.d/99-xdebug.ini; \
    fi

# --- Composer ---
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# --- Gosu ---
ARG GOSU_VERSION=1.17
RUN set -eux; \
    arch="$(dpkg --print-architecture)"; \
    case "$arch" in \
        amd64) gosu_arch='amd64' ;; \
        arm64) gosu_arch='arm64' ;; \
        *) echo "Unsupported arch: $arch"; exit 1 ;; \
    esac; \
    curl -fsSL -o /usr/local/bin/gosu \
        "https://github.com/tianon/gosu/releases/download/${GOSU_VERSION}/gosu-${gosu_arch}"; \
    chmod +x /usr/local/bin/gosu; \
    gosu --version

# --- Git safe.directory ---
RUN git config --system --add safe.directory /var/www/html

# --- Composer home для www-data ---
RUN mkdir -p /var/www/.composer \
    && chown -R www-data:www-data /var/www/.composer

# --- Права на корень проекта (на случай read-only bind-mount с Windows) ---
RUN chown -R www-data:www-data /var/www/html || true
RUN chmod -R ug+rwX /var/www/html || true

# --- Конфиги PHP ---
COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-app.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/www.conf
COPY docker/php/entrypoint.sh /usr/local/bin/docker-laravel-entrypoint
RUN chmod +x /usr/local/bin/docker-laravel-entrypoint

ENTRYPOINT ["docker-laravel-entrypoint"]
CMD ["php-fpm"]