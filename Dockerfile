FROM php:8.3-cli-bookworm AS extensions
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql \
    && pecl install redis-6.1.0 \
    && docker-php-ext-enable redis

FROM php:8.3-cli-bookworm
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq5 \
    && rm -rf /var/lib/apt/lists/*
COPY --from=extensions /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
COPY --from=extensions /usr/local/etc/php/conf.d/docker-php-ext-pdo_pgsql.ini /usr/local/etc/php/conf.d/
COPY --from=extensions /usr/local/etc/php/conf.d/docker-php-ext-redis.ini /usr/local/etc/php/conf.d/
WORKDIR /app
COPY --chown=www-data:www-data public/ public/
COPY --chown=www-data:www-data src/ src/
COPY --chown=www-data:www-data database/ database/
COPY docker/start.sh /usr/local/bin/start-classroom
RUN sed -i 's/\r$//' /usr/local/bin/start-classroom
RUN mkdir var && chown www-data:www-data var
USER www-data
EXPOSE 8000
CMD ["sh", "/usr/local/bin/start-classroom"]
