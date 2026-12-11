# syntax=docker/dockerfile:1.7

# ==============================================================================
# Stage 1: Base PHP 8.4 + Extensions + Composer + RoadRunner
# ==============================================================================
FROM php:8.4-fpm-alpine AS base

WORKDIR /var/www/html

# Install system dependencies & PHP extensions required by Laravel 13 + Filament 4
RUN apk add --no-cache \
    bash \
    curl \
    git \
    icu-dev \
    linux-headers \
    libpng-dev \
    libjpeg-turbo-dev \
    libwebp-dev \
    freetype-dev \
    libzip-dev \
    oniguruma-dev \
    postgresql-dev \
    unzip \
    zip \
    $PHPIZE_DEPS \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
        bcmath \
        exif \
        gd \
        intl \
        opcache \
        pcntl \
        pdo_pgsql \
        pgsql \
        sockets \
        zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del --no-network $PHPIZE_DEPS \
    && rm -rf /tmp/pear /var/cache/apk/*

# Install Composer 2
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Install RoadRunner binary for Laravel Octane
COPY --from=ghcr.io/roadrunner-server/roadrunner:2024.3 /usr/bin/rr /usr/local/bin/rr

# Copy PHP & OPcache configuration + entrypoint/healthcheck scripts
COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/opcache.ini
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
COPY docker/healthcheck.sh /usr/local/bin/healthcheck.sh
RUN chmod +x /usr/local/bin/entrypoint.sh /usr/local/bin/healthcheck.sh

# ==============================================================================
# Stage 2: Node 20 + pnpm (for frontend build & dev tooling)
# ==============================================================================
FROM node:20-alpine AS node-base
RUN corepack enable && corepack prepare pnpm@9.15.9 --activate

# ==============================================================================
# Stage 3: Development Target (includes Node 20, pnpm, Composer, dev tools)
# ==============================================================================
FROM base AS dev

COPY --from=node-base /usr/local/bin/node /usr/local/bin/node
COPY --from=node-base /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -sf /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -sf /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx \
    && ln -sf /usr/local/lib/node_modules/corepack/dist/corepack.js /usr/local/bin/corepack \
    && corepack enable && corepack prepare pnpm@9.15.9 --activate

ENV APP_ENV=local \
    OPCACHE_VALIDATE_TIMESTAMPS=1

EXPOSE 8080

HEALTHCHECK --interval=15s --timeout=5s --start-period=20s --retries=3 \
    CMD ["/usr/local/bin/healthcheck.sh"]

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["web"]

# ==============================================================================
# Stage 4: Production Vendor & Assets Builder
# ==============================================================================
FROM base AS vendor-builder
COPY . /var/www/html
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && if [ -f composer.json ]; then \
        composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader; \
    fi

FROM node-base AS assets-builder
WORKDIR /var/www/html
COPY . /var/www/html
RUN if [ -f package.json ]; then \
        pnpm install --frozen-lockfile; \
        pnpm run build; \
    fi

# ==============================================================================
# Stage 5: Production Target (minimal, non-root, OPcache tuned)
# ==============================================================================
FROM base AS prod

ENV APP_ENV=production \
    APP_DEBUG=false \
    OPCACHE_VALIDATE_TIMESTAMPS=0

# Create non-root user for least-privilege runtime
RUN addgroup -g 1000 -S appgroup \
    && adduser -u 1000 -S appuser -G appgroup

COPY --chown=appuser:appgroup . /var/www/html
COPY --from=vendor-builder --chown=appuser:appgroup /var/www/html/vendor /var/www/html/vendor
COPY --from=assets-builder --chown=appuser:appgroup /var/www/html/public /var/www/html/public

RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R appuser:appgroup storage bootstrap/cache

USER appuser

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=30s --retries=3 \
    CMD ["/usr/local/bin/healthcheck.sh"]

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["web"]
