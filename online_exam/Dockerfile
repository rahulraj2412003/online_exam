# Use the official PHP image with Apache
FROM php:8.2-apache

# Install the MySQL extension so PHP can talk to your database
RUN docker-php-ext-install mysqli && docker-php-ext-enable mysqli

# Copy your project files into the web server directory
COPY . /var/www/html/

# Make sure Apache can read the files
RUN chown -R www-data:www-data /var/www/html/

# Expose the default web port
EXPOSE 80
