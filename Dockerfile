FROM php:8.2-apache

# Habilitar extensión PDO MySQL para conectar con MariaDB/MySQL
RUN docker-php-ext-install pdo pdo_mysql

# Copiar aplicación PHP al DocumentRoot de Apache
COPY . /var/www/html/

EXPOSE 80
