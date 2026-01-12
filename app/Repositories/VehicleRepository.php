<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;
use PDO;


final class VehicleRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::instance();
    }

    /** Find by plate, or create if missing. Returns vehicle ID. */
    public function findOrCreateByPlate(string $plateNo, string $makeModel, ?int $year = null): int
    {
        
        $stmt = $this->pdo->prepare("SELECT id FROM vehicles WHERE plate_no = ? LIMIT 1");
        $stmt->execute([$plateNo]);
        $id = $stmt->fetchColumn();
        if ($id) {
            return (int)$id;
        }

        $stmt = $this->pdo->prepare(
            "INSERT INTO vehicles (plate_no, make_model, year, created_at)
             VALUES (?,?,?, NOW())"
        );
        $stmt->execute([$plateNo, $makeModel, $year]);
        return (int)$this->pdo->lastInsertId();
    }

    /** Attach a vehicle to a project, optionally with a driver (employee). UPSERT semantics. */
    public function attachToProject(int $projectId, int $vehicleId, ?int $driverEmployeeId = null): bool
    {
        // dd($projectId);
        // Requires UNIQUE KEY on (project_id, vehicle_id) in project_vehicles
        $stmt = $this->pdo->prepare(
            "INSERT INTO project_vehicles (project_id, vehicle_id, driver_employee_id, attached_at)
             VALUES (?,?,?, NOW())
             ON DUPLICATE KEY UPDATE driver_employee_id = VALUES(driver_employee_id), attached_at = attached_at"
        );
        return $stmt->execute([$projectId, $vehicleId, $driverEmployeeId]);
    }

    /**
     * Returns vehicles for a project with driver info and total fuel (liters & amount).
     * @return array<int, array<string,mixed>>
     */
    public function projectVehicles(int $projectId): array
    {
        // print_r($projectId);exit;
        $sql = "
            SELECT
                v.id AS vehicle_id,
                v.plate_no,
                v.make_model,
                v.year,
                pv.driver_employee_id,
                e.full_name AS driver_name,
                COALESCE(SUM(vfr.liters), 0) AS total_liters,
                COALESCE(SUM(vfr.amount), 0) AS total_amount
            FROM project_vehicles pv
            INNER JOIN vehicles v ON v.id = pv.vehicle_id
            LEFT JOIN employees e ON e.id = pv.driver_employee_id
            LEFT JOIN vehicle_fuel_receipts vfr ON vfr.project_id = pv.project_id AND vfr.vehicle_id = pv.vehicle_id
            WHERE pv.project_id = :pid
            GROUP BY v.id, v.plate_no, v.make_model, v.year, pv.driver_employee_id, e.full_name
            ORDER BY v.plate_no ASC, v.id ASC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':pid' => $projectId]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string,mixed>> */
    public function odometerList(int $vehicleId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, vehicle_id, reading_date, km, note, created_at
             FROM vehicle_odometer
             WHERE vehicle_id = ?
             ORDER BY reading_date DESC, id DESC"
        );
        $stmt->execute([$vehicleId]);
        return $stmt->fetchAll();
    }

    /** @return int Inserted odometer record ID */
    public function addOdometer(int $vehicleId, string $date, float $km, ?string $note = null): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO vehicle_odometer (vehicle_id, reading_date, km, note, created_at)
             VALUES (?,?,?,?, NOW())"
        );
        $stmt->execute([$vehicleId, $date, $km, $note]);
        return (int)$this->pdo->lastInsertId();
    }
}
