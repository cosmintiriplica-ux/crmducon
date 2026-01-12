<?php
namespace App\Repositories;

use PDO;

class ProjectRateRepository
{
    public static function getRatesByProject(int $projectId): array
    {
        $db = \src\Database::pdo();
        $stmt = $db->prepare('SELECT employee_id, hourly_rate FROM project_employee_rates WHERE project_id = :pid');
        $stmt->execute([':pid' => $projectId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $out = [];
        foreach ($rows as $r) {
            $out[(int)$r['employee_id']] = (float)$r['hourly_rate'];
        }
        return $out;
    }

    public static function getRate(int $projectId, int $employeeId): float
    {
        $db = \src\Database::pdo();
        $stmt = $db->prepare('SELECT hourly_rate FROM project_employee_rates WHERE project_id=:pid AND employee_id=:eid');
        $stmt->execute([':pid'=>$projectId, ':eid'=>$employeeId]);
        $val = $stmt->fetchColumn();
        return $val !== false ? (float)$val : 0.0;
    }

    public static function upsertRate(int $projectId, int $employeeId, float $rate): void
    {
        $db = \src\Database::pdo();
        $stmt = $db->prepare('
            INSERT INTO project_employee_rates (project_id, employee_id, hourly_rate)
            VALUES (:pid, :eid, :rate)
            ON DUPLICATE KEY UPDATE hourly_rate = VALUES(hourly_rate)
        ');
        $stmt->execute([':pid'=>$projectId, ':eid'=>$employeeId, ':rate'=>$rate]);
    }
}
