ARG PHP_VERSION
FROM php:${PHP_VERSION}-cli

RUN apt-get update && apt-get install -y git-core libonig-dev zlib1g-dev libzip-dev zip unzip
RUN docker-php-ext-install zip && \
    if ! php --ri mbstring >/dev/null; then \
        docker-php-ext-install mbstring; \
    fi

ARG XDEBUG_VERSION
RUN curl -fsSL "https://xdebug.org/files/xdebug-${XDEBUG_VERSION}.tgz" -o /tmp/xdebug.tgz && \
    mkdir -p /usr/src/php/ext/xdebug && \
    tar -xzf /tmp/xdebug.tgz -C /usr/src/php/ext/xdebug --strip-components=1 && \
    docker-php-ext-install xdebug && \
    rm /tmp/xdebug.tgz

RUN php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');" && \
    php -r "if (hash_file('SHA384', 'composer-setup.php') === trim(file_get_contents('https://composer.github.io/installer.sig'))) { echo 'Installer verified'; } else { echo 'Installer corrupt'; unlink('composer-setup.php'); } echo PHP_EOL;" && \
    php composer-setup.php && \
    mv composer.phar /usr/local/bin/composer && \
    unlink composer-setup.php

WORKDIR /srv/www

CMD ["tail", "-f", "/dev/null"]
