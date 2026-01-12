<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;
use PDO;

final class ExpenseRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::instance();
    }

    /** @return array<int, array<string,mixed>> */
    public function listByProject(int $projectId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, project_id, doc_no, details, amount, expense_date, source, vehicle_id, created_by, created_at
             FROM expenses
             WHERE project_id = ?
             ORDER BY expense_date DESC, id DESC"
        );
        $stmt->execute([$projectId]);
        return $stmt->fetchAll();
    }

    /** @return int Inserted expense ID */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO expenses
                (project_id, doc_no, details, amount, expense_date, source, vehicle_id, created_by)
             VALUES (?,?,?,?,?,?,?,?)"
        );

        $stmt->execute([
            $data['project_id'],
            $data['doc_no'] ?? null,
            $data['details'] ?? null,
            $data['amount'],
            $data['expense_date'],
            $data['source'] ?? null,
            $data['vehicle_id'] ?? null,
            $data['created_by'] ?? null,
        ]);

        return (int)$this->pdo->lastInsertId();
    }
}
