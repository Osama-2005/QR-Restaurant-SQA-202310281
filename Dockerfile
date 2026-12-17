# Image of the web application: Apache + PHP 8.2, running as a non-root user.
# Multi-stage: the "check" stage verifies the code; only the runtime folders reach the final image.

# ---------- Stage 1: base runtime (Apache + PHP extensions) ----------
FROM php:8.2-apache AS base

# The base image can be older than Debian's latest security fixes, so "upgrade"
# installs them (see docs/security-findings.md). Then add the PHP database extensions.
RUN apt-get update && apt-get upgrade -y \
    && docker-php-ext-install pdo_mysql mysqli \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# ---------- Stage 2: check (never shipped) ----------
# Copies only the code that runs in production and checks its PHP syntax.
# A syntax error stops "docker build" here, so a broken image can never be produced.
FROM php:8.2-cli AS check
WORKDIR /app
COPY public/   public/
COPY src/      src/
COPY includes/ includes/
COPY config/   config/
RUN find . -name "*.php" -print0 | xargs -0 -n1 php -l > /dev/null

# ---------- Stage 3: production image ----------
FROM base AS production

# Only the public/ folder is reachable from the browser
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

# Point Apache to the document root, listen on 8080 (a non-root user cannot open port 80),
# enable the rewrite module and hide the Apache/PHP version in answers (less information for attackers)
RUN sed -ri -e "s!/var/www/html!${APACHE_DOCUMENT_ROOT}!g" /etc/apache2/sites-available/*.conf \
    && sed -ri -e "s!/var/www/!${APACHE_DOCUMENT_ROOT}!g" /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && sed -ri -e 's!^Listen 80$!Listen 8080!' /etc/apache2/ports.conf \
    && sed -ri -e 's!<VirtualHost \*:80>!<VirtualHost *:8080>!' /etc/apache2/sites-available/000-default.conf \
    && a2enmod rewrite \
    && printf "ServerTokens Prod\nServerSignature Off\n" > /etc/apache2/conf-available/security-hardening.conf \
    && a2enconf security-hardening \
    && printf "expose_php = Off\n" > /usr/local/etc/php/conf.d/security.ini

# Copy only the checked runtime code from stage 2 (no tests, docs, CI files or .git)
WORKDIR /var/www/html
COPY --from=check --chown=www-data:www-data /app/ ./

# Do not run the web server as root
USER www-data

EXPOSE 8080

# Docker marks the container unhealthy when the app or its database stops answering
HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD php -r "exit(@file_get_contents('http://localhost:8080/health.php') === false ? 1 : 0);"
