#!/bin/sh
set -e

echo "==> Menyiapkan direktori storage..."
mkdir -p \
    storage/app/public \
    storage/app/mpdf \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache
chmod -R 775 storage bootstrap/cache || true

echo "==> Membuat symlink public/storage..."
php artisan storage:link --force || true

echo "==> Menjalankan migrasi database..."
php artisan migrate --force

echo "==> Menjalankan seeder awal (tanpa akun demo di production)..."
php artisan db:seed --force

# Buat akun Admin awal secara otomatis jika ADMIN_USERNAME & ADMIN_PASSWORD diset di Railway
if [ -n "$ADMIN_USERNAME" ] && [ -n "$ADMIN_PASSWORD" ]; then
    echo "==> Memeriksa akun Admin awal ($ADMIN_USERNAME)..."
    php -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        $username = trim((string) getenv("ADMIN_USERNAME"));
        $password = (string) getenv("ADMIN_PASSWORD");
        $name = trim((string) getenv("ADMIN_NAME")) ?: "Administrator Pondok";
        if ($username !== "" && strlen($password) >= 8) {
            if (! App\Models\User::where("username", $username)->exists()) {
                App\Models\User::create([
                    "name" => $name,
                    "username" => $username,
                    "password" => Illuminate\Support\Facades\Hash::make($password),
                    "role" => App\Enums\UserRole::Admin,
                    "is_active" => true,
                ]);
                echo "Akun admin \"$username\" berhasil dibuat.\n";
            } else {
                echo "Akun admin \"$username\" sudah ada, dilewati.\n";
            }
        } else {
            echo "ADMIN_PASSWORD harus minimal 8 karakter, dilewati.\n";
        }
    '
fi

echo "==> Mengoptimalkan cache Laravel..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

PORT_TO_USE="${PORT:-8080}"
echo "==> Menjalankan server E-Rapor Pesantren di 0.0.0.0:${PORT_TO_USE}..."
exec php artisan serve --host=0.0.0.0 --port="${PORT_TO_USE}" --no-reload
