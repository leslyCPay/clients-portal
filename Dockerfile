FROM php:8.2.0-apache
WORKDIR /var/www/html

RUN echo "max_execution_time=1500" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini

RUN a2enmod headers \
    && sed -ri -e 's/^([ \t]*)(<\/VirtualHost>)/\1\tHeader set Access-Control-Allow-Origin "*"\n\1\2/g' /etc/apache2/sites-available/*.conf
ENV TERM xterm

# Could not reliably determine the server's fully qualified domain name, using 172.17.0.2. Set the 'ServerName' directive globally to suppress this message
RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf
RUN service apache2 restart

# EXPOSE 80
EXPOSE 80

# Copia los archivos del proyecto y restaura las dependencias
# COPY . . /var/www/html/apirest-laravellumen/
COPY . .

# Copiar el archivo de configuración de Apache
COPY apache.conf /etc/apache2/sites-available/000-default.conf

# Cambiar los permisos de los archivos y directorios de Laravel
RUN chown -R www-data:www-data /var/www/html && \
    chmod -R 755 /var/www/html/storage

# Mod Rewrite
RUN a2enmod rewrite

# Linux Library
RUN apt-get update -y && apt-get install -y \
    libicu-dev \
    libmariadb-dev \
    unzip zip \
    zlib1g-dev \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    libzip-dev \
        zip \
        && docker-php-ext-install zip

# Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer
RUN composer install

#Link Storage for documents
RUN php artisan storage:link

#Zip for download documents
RUN docker-php-ext-install zip

# Copiamos el archivo de configuración de ejemplo de Laravel
RUN cp .env.example .env

# PHP Extension
RUN docker-php-ext-install gettext intl gd mysqli pdo pdo_mysql zip

RUN docker-php-ext-configure gd --enable-gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) gd

CMD ["apache2-foreground"]
