# ConseilPlus+ en ligne (Render) : PHP 8.3 + Apache, base MySQL distante (TiDB Cloud).
# Réglages et secrets : variables d'environnement définies sur Render (voir docs/DEPLOIEMENT.md).
FROM php:8.3-apache

# Extensions utilisées par le site : PDO MySQL, intl (dates en français, tri alphabétique)
# ca-certificates : certificats du système, pour la connexion chiffrée à la base (TiDB Cloud)
RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev ca-certificates \
    && docker-php-ext-install pdo_mysql intl \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod remoteip headers rewrite \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY docker/apache.conf /etc/apache2/conf-enabled/conseilplus.conf
# Cookies de session protégés, version de PHP masquée (docker/securite.ini)
COPY docker/securite.ini $PHP_INI_DIR/conf.d/securite.ini
# Sessions en base : elles survivent aux redémarrages du conteneur (includes/session-bdd.php)
RUN echo "auto_prepend_file = /var/www/html/includes/session-site.php" > $PHP_INI_DIR/conf.d/sessions.ini
COPY . /var/www/html/

# Les fichiers de configuration lisent les variables d'environnement (valeurs locales par défaut)
RUN cp /var/www/html/config.example.php /var/www/html/config.php \
    && cp /var/www/html/bureau/config.example.php /var/www/html/bureau/config.php

# Le formulaire de contact appelle l'API à l'intérieur du conteneur
ENV URL_INTERNE=http://127.0.0.1

EXPOSE 80
