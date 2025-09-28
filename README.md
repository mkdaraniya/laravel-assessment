# Laravel Bulk Import Project

This guide explains how to install and configure the Laravel project for bulk user imports and image uploads, including queue setup, PHP configuration, mock CSV generation, testing, and seeding.

## Prerequisites

- **PHP** >= 8.1
- **Composer**
- **MySQL**
- **Laravel CLI**
- **Redis** (optional, for queue processing)

## Installation

1. **Extract Project**

unzip laravel_assessment.zip
cd laravel_assessment


2. **Install Dependencies**

composer install


3. **Set Up Environment**
- Copy `.env.example` to `.env`:

cp .env.example .env

- Update `.env` with your database credentials:

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database
DB_USERNAME=your_username
DB_PASSWORD=your_password

- Configure queue driver (recommended: `redis` or `database`):

QUEUE_CONNECTION=database

- Generate application key:

php artisan key:generate


4. **Run Migrations**

php artisan migrate


5. **Configure Storage**
- Ensure storage directory is writable:

chmod -R 775 storage
chown -R www-data:www-data storage

- Link storage for public access:

php artisan storage:link


## PHP Configuration (php.ini)

Modify `php.ini` (e.g., `/etc/php/8.1/fpm/php.ini`) for large file uploads and queue processing:


memory_limit = 512M
upload_max_filesize = 50M
post_max_size = 50M
max_execution_time = 1800
max_input_time = 3600


For MySQL, increase sort buffer size to prevent `SQLSTATE[HY001]` errors:
- Edit MySQL configuration (e.g., `/etc/mysql/my.cnf`):

[mysqld]
sort_buffer_size = 4M

- Restart MySQL:

sudo service mysql restart


Restart PHP-FPM:

sudo service php8.1-fpm restart


## Running the Queue Worker

Start the queue worker for processing bulk imports and image uploads:

php artisan queue:work --tries=1 --timeout=1800


For production, use Supervisor:

sudo apt-get install supervisor
sudo nano /etc/supervisor/conf.d/laravel-worker.conf


Add:

[program:laravel-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/project/artisan queue:work --tries=1 --timeout=1800
autostart=true
autorestart=true
user=www-data
numprocs=4
redirect_stderr=true
stdout_logfile=/path/to/project/storage/logs/worker.log


Start Supervisor:

sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start laravel-worker:*


## Uploading Images and CSV

1. **Upload Images First**
   - Initialize image upload:

http://127.0.0.1:8000/upload


2. **Import CSV**
- Download sample CSV:

http://127.0.0.1:8000/import

## Generating Mock CSV

Generate a mock CSV for testing:

php artisan generate:mock-csv --rows=10000 --filename=mock_users.csv

- Output is saved to `storage/app/mock_data/mock_users.csv`.
- The CSV includes intentional errors and duplicates for testing.

## Running Tests

Run all tests (feature and unit):

php artisan test


The project includes simplified test cases for core features:
- **BulkImportFeatureTest.php**: Tests CSV import queuing via `/import/users` endpoint.
- **ImageUploadFeatureTest.php**: Tests image upload initialization via `/upload/initialize` endpoint.
- **BulkImportServiceTest.php**: Tests user creation via `BulkImportService`.
- **ImageUploadServiceTest.php**: Tests upload record creation via `ImageUploadService`.

## Seeding the Database

Seed the database with sample users:

php artisan db:seed

- Creates 100 random users and one test user (`test@example.com`).

## Notes

- Upload images before importing CSV to match `primary_image_filename` with `original_filename` in the `uploads` table.
- Ensure images are in `completed` status in `uploads` table to avoid `Image file not found` errors.
- Monitor queue worker logs in `storage/logs/worker.log` for debugging.
- Adjust `sort_buffer_size` in MySQL if `SQLSTATE[HY001]` errors occur during large queries.

