# Ducon Vehicle & Expenses – PHP Repositories + Service

This bundle contains three PHP classes wired for PDO + MySQL:

- `App\Repositories\ExpenseRepository`
- `App\Repositories\VehicleRepository`
- `App\Services\VehicleFuelService`
- `App\Support\Database` (simple PDO singleton)

They implement exactly the methods you outlined, with safe prepared statements and a transaction for fuel → expense mirroring.

## Folder structure

```
app/
  Repositories/
    ExpenseRepository.php
    VehicleRepository.php
  Services/
    VehicleFuelService.php
  Support/
    Database.php
config/
  db.php        # optional, sets ENV vars on shared hosting
composer.json   # PSR-4 autoload
```

## Database prerequisites

Expected tables with (suggested) columns:

- `vehicles` (id PK, plate_no UNIQUE, make_model, year, created_at)
- `project_vehicles` (id PK, project_id, vehicle_id, driver_employee_id NULL, attached_at, UNIQUE(project_id, vehicle_id))
- `employees` (id PK, full_name, ...)
- `vehicle_fuel_receipts` (id PK, vehicle_id, project_id, receipt_no, station NULL, liters, price_per_l, amount, receipt_date DATE, odometer_km NULL, expense_id NULL, created_by, created_at)
- `vehicle_odometer` (id PK, vehicle_id, reading_date DATE, km, note NULL, created_at)
- `expenses` (id PK, project_id, doc_no, details, amount, expense_date DATE, source, vehicle_id NULL, created_by, created_at)

> Adjust names to your schema if they differ.

## Install locally

1. Make sure PHP 8.1+ and Composer are available.
2. In your project root:
   ```bash
   composer dump-autoload
   ```
3. Bootstrap your app (either) by setting env vars `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, … or include `config/db.php` early.

## Usage (example)

```php
<?php
require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/config/db.php'; // optional on shared hosting

use App\Repositories\VehicleRepository;
use App\Repositories\ExpenseRepository;
use App\Services\VehicleFuelService;

$vehRepo = new VehicleRepository();
$expRepo = new ExpenseRepository();
$svc = new VehicleFuelService();

$vehicleId = $vehRepo->findOrCreateByPlate('B-12-ABC', 'Dacia Duster', 2021);
$vehRepo->attachToProject(10, $vehicleId, 5);

[$fuelId, $expenseId] = $svc->addFuelReceiptAndExpense(
  $vehicleId,
  10,
  [
    'receipt_no' => 'BF12345',
    'station' => 'OMV',
    'liters' => 42.7,
    'price_per_l' => 7.89,
    'receipt_date' => '2025-10-10',
    'odometer_km' => 51234.0,
  ],
  1 // created_by user id
);

$expenses = $expRepo->listByProject(10);
```

## Where to upload on FTP (shared hosting)

- If you have a `public_html/` (or `www/`) web root:
  - Upload the **`app/`** and **`config/`** folders **outside** `public_html/` if your host allows it (more secure). Example:
    ```
    /home/youruser/app/
    /home/youruser/config/
    /home/youruser/public_html/index.php
    ```
  - If you cannot place them outside, put them **inside** but outside the web-accessible paths you route to (e.g. not directly linked). Example:
    ```
    /home/youruser/public_html/app/
    /home/youruser/public_html/config/
    ```
- Add `require '/path/to/config/db.php';` in your bootstrap (or set env vars in cPanel).  
- Ensure `composer.json` is at your project root; run `composer dump-autoload` once, or upload your vendor folder.

## Minimal `composer.json`

This file maps the `App\` namespace to the `app/` folder for autoloading.

```json
{
  "name": "ducon/vehicle-expenses",
  "type": "project",
  "require": {},
  "autoload": {
    "psr-4": {
      "App\\": "app/"
    }
  }
}
```
