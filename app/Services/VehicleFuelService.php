<?php
declare(strict_types=1);

namespace App\Services;

use App\Support\Database;
use PDO;
use Throwable;

final class VehicleFuelService
{
    /**
     * Adds a fuel receipt and mirrors it as an expense within a single DB transaction.
     * Returns [fuelReceiptId, expenseId].
     *
     * Expected $payload keys:
     * - receipt_no (string)
     * - station (string|null)
     * - liters (float)
     * - price_per_l (float)
     * - receipt_date (Y-m-d)
     * - odometer_km (float|null)
     */
    public function addFuelReceiptAndExpense(int $vehicleId, int $projectId, array $payload, int $userId): array
    {
        $pdo = Database::instance();
        try {
            $pdo->beginTransaction();

            // 1) Insert fuel receipt
            $stmt = $pdo->prepare("INSERT INTO vehicle_fuel_receipts
                (vehicle_id, project_id, receipt_no, station, liters, price_per_l, amount, receipt_date, odometer_km, created_by, created_at)
                VALUES (?,?,?,?,?,?,?,?,?,?, NOW())");
            $amount = (float)$payload['liters'] * (float)$payload['price_per_l'];
            $stmt->execute([
                $vehicleId,
                $projectId,
                $payload['receipt_no'],
                $payload['station'] ?? null,
                $payload['liters'],
                $payload['price_per_l'],
                $amount,
                $payload['receipt_date'],
                $payload['odometer_km'] ?? null,
                $userId,
            ]);
            $fuelId = (int)$pdo->lastInsertId();

            // 2) Mirror in expenses
            $stmt = $pdo->prepare("INSERT INTO expenses
                (project_id, doc_no, details, amount, expense_date, source, vehicle_id, created_by, created_at)
                VALUES (?,?,?,?,?,?,?,?, NOW())");
            $details = sprintf(
                'Combustibil vehicul #%d — bon %s%s',
                $vehicleId,
                (string)$payload['receipt_no'],
                !empty($payload['station']) ? ' (' . $payload['station'] . ')' : ''
            );
            $stmt->execute([
                $projectId,
                $payload['receipt_no'],
                $details,
                $amount,
                $payload['receipt_date'],
                'vehicle_fuel',
                $vehicleId,
                $userId,
            ]);
            $expenseId = (int)$pdo->lastInsertId();

            // 3) Link back
            $upd = $pdo->prepare("UPDATE vehicle_fuel_receipts SET expense_id = ? WHERE id = ?");
            $upd->execute([$expenseId, $fuelId]);

            $pdo->commit();
            return [$fuelId, $expenseId];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
