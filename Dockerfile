# Menggunakan base image resmi PHP 8.3 CLI
FROM php:8.3-cli

# Install dependency sistem dan ekstensi PHP yang dibutuhkan Laravel & MySQL
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libsqlite3-dev \
    zip \
    unzip \
    && docker-php-ext-install pdo_mysql pdo_sqlite mbstring exif pcntl bcmath gd \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Ambil Composer dari image resmi Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set direktori kerja di dalam container
WORKDIR /var/www/html

# Salin seluruh source code aplikasi ke dalam container
COPY . .

# Pasang dependensi Laravel (folder vendor tidak ada di GitHub)
RUN composer install --no-dev --optimize-autoloader --no-interaction

# Pastikan direktori storage dan bootstrap/cache tersedia sebelum chmod
RUN mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/testing \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# Buka port 8000 untuk Laravel
EXPOSE 8000

# Tunggu database siap, jalankan migrasi & seeder, lalu jalankan server Laravel
CMD ["sh", "-c", "php -r 'if (getenv(\"DB_CONNECTION\") === \"mysql\") { for ($i = 0; $i < 30; $i++) { try { new PDO(\"mysql:host=\" . getenv(\"DB_HOST\") . \";port=\" . (getenv(\"DB_PORT\") ?: 3306) . \";dbname=\" . getenv(\"DB_DATABASE\"), getenv(\"DB_USERNAME\"), getenv(\"DB_PASSWORD\")); break; } catch (Throwable $e) { sleep(2); } } }' && php artisan migrate --force && php artisan db:seed --force && exec php artisan serve --host=0.0.0.0 --port=${PORT:-8000}"]
