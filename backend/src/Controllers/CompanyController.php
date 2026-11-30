<?php
declare(strict_types=1);

namespace HalfWay2\Controllers;

use HalfWay2\Config\Database;
use PDO;

final class CompanyController
{
    public function index(array $query): array
    {
        $pdo = Database::connection();
        $where = ['1 = 1'];
        $params = [];

        if (!empty($query['search'])) {
            $like = '%' . strtolower(trim((string) $query['search'])) . '%';
            $where[] = '(LOWER(c.name) LIKE ? OR LOWER(c.sector) LIKE ? OR LOWER(c.city) LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if (isset($query['verified']) && $query['verified'] !== '') {
            $where[] = 'c.verified = ?';
            $params[] = (int) $query['verified'];
        }

        $sql = 'SELECT c.*,
                       (SELECT COUNT(*) FROM items i WHERE i.company_id = c.id) AS jobs_total,
                       (SELECT COUNT(*) FROM items i WHERE i.company_id = c.id AND i.status = "aberta") AS jobs_open
                FROM companies c
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY c.verified DESC, c.id DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return ['status' => 200, 'data' => ['companies' => $stmt->fetchAll()]];
    }

    public function store(array $body, array $user): array
    {
        $name = trim((string) ($body['name'] ?? ''));
        $cnpj = trim((string) ($body['cnpj'] ?? ''));
        $sector = trim((string) ($body['sector'] ?? 'Tecnologia'));
        $size = trim((string) ($body['size'] ?? 'Media'));
        $city = trim((string) ($body['city'] ?? 'Sao Paulo'));
        $state = strtoupper(trim((string) ($body['state'] ?? 'SP')));
        $website = trim((string) ($body['website'] ?? ''));
        $description = trim((string) ($body['description'] ?? ''));
        $verified = isset($body['verified']) ? ((int) (bool) $body['verified']) : 1;

        if ($name === '' || $cnpj === '' || $description === '') {
            return ['status' => 422, 'data' => ['error' => 'Preencha nome da empresa, CNPJ e descricao.']];
        }

        $pdo = Database::connection();
        $dup = $pdo->prepare('SELECT id FROM companies WHERE cnpj = ?');
        $dup->execute([$cnpj]);
        if ($dup->fetch()) {
            return ['status' => 409, 'data' => ['error' => 'Ja existe uma empresa cadastrada com este CNPJ.']];
        }

        $stmt = $pdo->prepare(
            'INSERT INTO companies (name, cnpj, sector, size, city, state, website, description, verified, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$name, $cnpj, $sector, $size, $city, $state, $website, $description, $verified, (int) $user['id']]);

        $id = (int) $pdo->lastInsertId();
        return ['status' => 201, 'data' => ['company' => $this->findOne($pdo, $id)]];
    }

    public function update(int $id, array $body): array
    {
        $pdo = Database::connection();
        $existing = $this->findOne($pdo, $id);
        if (!$existing) {
            return ['status' => 404, 'data' => ['error' => 'Empresa nao encontrada.']];
        }

        $name = trim((string) ($body['name'] ?? $existing['name']));
        $cnpj = trim((string) ($body['cnpj'] ?? $existing['cnpj']));
        $sector = trim((string) ($body['sector'] ?? $existing['sector']));
        $size = trim((string) ($body['size'] ?? $existing['size']));
        $city = trim((string) ($body['city'] ?? $existing['city']));
        $state = strtoupper(trim((string) ($body['state'] ?? $existing['state'])));
        $website = trim((string) ($body['website'] ?? $existing['website']));
        $description = trim((string) ($body['description'] ?? $existing['description']));
        $verified = array_key_exists('verified', $body) ? (int) (bool) $body['verified'] : (int) $existing['verified'];

        $stmt = $pdo->prepare(
            'UPDATE companies
             SET name = ?, cnpj = ?, sector = ?, size = ?, city = ?, state = ?, website = ?, description = ?, verified = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ?'
        );
        $stmt->execute([$name, $cnpj, $sector, $size, $city, $state, $website, $description, $verified, $id]);

        return ['status' => 200, 'data' => ['company' => $this->findOne($pdo, $id)]];
    }

    public function destroy(int $id): array
    {
        $pdo = Database::connection();
        $existing = $this->findOne($pdo, $id);
        if (!$existing) {
            return ['status' => 404, 'data' => ['error' => 'Empresa nao encontrada.']];
        }
        $pdo->prepare('DELETE FROM companies WHERE id = ?')->execute([$id]);
        return ['status' => 200, 'data' => ['deleted' => true, 'id' => $id]];
    }

    private function findOne(PDO $pdo, int $id): ?array
    {
        $stmt = $pdo->prepare(
            'SELECT c.*,
                    (SELECT COUNT(*) FROM items i WHERE i.company_id = c.id) AS jobs_total,
                    (SELECT COUNT(*) FROM items i WHERE i.company_id = c.id AND i.status = "aberta") AS jobs_open
             FROM companies c WHERE c.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }
}
