FROM php:8.2-apache

# 1. Cài đặt các gói hệ thống cần thiết và gnupg để xác thực package
RUN apt-get update && apt-get install -y \
    gnupg2 \
    unixodbc-dev \
    libgssapi-krb5-2

# 2. Thêm Key và Repository của Microsoft (Để tải Driver ODBC)
RUN curl -fsSL https://packages.microsoft.com/keys/microsoft.asc | gpg --dearmor -o /usr/share/keyrings/microsoft-prod.gpg \
    && curl https://packages.microsoft.com/config/debian/12/prod.list > /etc/apt/sources.list.d/mssql-release.list \
    && apt-get update

# 3. Cài đặt Microsoft ODBC Driver 18
# ACCEPT_EULA=Y là bắt buộc để tự động đồng ý điều khoản
RUN ACCEPT_EULA=Y apt-get install -y msodbcsql18

# 4. Cài đặt Driver PHP cho SQL Server (sqlsrv và pdo_sqlsrv) thông qua PECL
RUN pecl install sqlsrv pdo_sqlsrv

# 5. Kích hoạt extension trong PHP
RUN docker-php-ext-enable sqlsrv pdo_sqlsrv

# 6. Bật mod_rewrite cho Apache (như cũ)
RUN a2enmod rewrite

# 7. Copy code vào
COPY . /var/www/html/