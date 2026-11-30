<?php
declare(strict_types=1);

namespace HalfWay2\Controllers;

use HalfWay2\Config\Database;
use PDO;

/**
 * CRUD (Servicos): Servicos de Recrutamento, Divulgacao, Verificacao e Carreira.
 */
final class ServiceController
{
    public function index(array $query): array
    {
        $pdo = Database::connection();
        $where = ['1 = 1'];
        $params = [];

        if (!empty($query['search'])) {
            $like = '%' . strtolower(trim((string) $query['search'])) . '%';
            $where[] = '(LOWER(s.name) LIKE ? OR LOWER(s.provider_name) LIKE ? OR LOWER(s.description) LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        if (!empty($query['category'])) {
            $where[] = 's.category = ?';
            $params[] = (string) $query['category'];
        }
        if (!empty($query['delivery_mode'])) {
            $where[] = 's.delivery_mode = ?';
            $params[] = (string) $query['delivery_mode'];
        }
        if (!empty($query['status'])) {
            $where[] = 's.status = ?';
            $params[] = (string) $query['status'];
        }

        $sql = 'SELECT s.*, c.name AS company_name
                FROM services s
                LEFT JOIN companies c ON c.id = s.company_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY s.id DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return ['status' => 200, 'data' => ['services' => $stmt->fetchAll()]];
    }

    public function show(int $id): array
    {
        $pdo = Database::connection();
        $service = $this->findOne($pdo, $id);
        if (!$service) {
            return ['status' => 404, 'data' => ['error' => 'Servico nao encontrado.']];
        }
        return ['status' => 200, 'data' => ['service' => $service]];
    }

    public function store(array $body, array $user): array
    {
        $name = trim((string) ($body['name'] ?? ''));
        $category = trim((string) ($body['category'] ?? 'Divulgacao'));
        $providerName = trim((string) ($body['provider_name'] ?? ($user['company_name'] ?? 'HalfWay2 Corporate')));
        $deliveryMode = trim((string) ($body['delivery_mode'] ?? 'Online'));
        $price = (float) ($body['price'] ?? 0);
        $durationDays = max(1, (int) ($body['duration_days'] ?? 7));
        $slaHours = max(1, (int) ($body['sla_hours'] ?? 24));
        $description = trim((string) ($body['description'] ?? ''));
        $status = trim((string) ($body['status'] ?? 'ativo'));
        $companyId = !empty($body['company_id']) ? (int) $body['company_id'] : null;

        if ($name === '' || $description === '') {
            return ['status' => 422, 'data' => ['error' => 'Informe o nome e a descricao do servico.']];
        }
        if ($price < 0) {
            return ['status' => 422, 'data' => ['error' => 'O valor do servico nao pode ser negativo.']];
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO services
            (company_id, name, category, provider_name, delivery_mode, price, duration_days, sla_hours, description, status, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $companyId, $name, $category, $providerName, $deliveryMode,
            $price, $durationDays, $slaHours, $description, $status, (int) $user['id'],
        ]);

        $id = (int) $pdo->lastInsertId();
        return ['status' => 201, 'data' => ['service' => $this->findOne($pdo, $id)]];
    }

    public function update(int $id, array $body): array
    {
        $pdo = Database::connection();
        $existing = $this->findOne($pdo, $id);
        if (!$existing) {
            return ['status' => 404, 'data' => ['error' => 'Servico nao encontrado.']];
        }

        $companyId = array_key_exists('company_id', $body)
            ? (!empty($body['company_id']) ? (int) $body['company_id'] : null)
            : $existing['company_id'];
        $name = trim((string) ($body['name'] ?? $existing['name']));
        $category = trim((string) ($body['category'] ?? $existing['category']));
        $providerName = trim((string) ($body['provider_name'] ?? $existing['provider_name']));
        $deliveryMode = trim((string) ($body['delivery_mode'] ?? $existing['delivery_mode']));
        $price = isset($body['price']) ? (float) $body['price'] : (float) $existing['price'];
        $durationDays = isset($body['duration_days']) ? max(1, (int) $body['duration_days']) : (int) $existing['duration_days'];
        $slaHours = isset($body['sla_hours']) ? max(1, (int) $body['sla_hours']) : (int) $existing['sla_hours'];
        $description = trim((string) ($body['description'] ?? $existing['description']));
        $status = trim((string) ($body['status'] ?? $existing['status']));

        $stmt = $pdo->prepare(
            'UPDATE services
             SET company_id = ?, name = ?, category = ?, provider_name = ?, delivery_mode = ?,
                 price = ?, duration_days = ?, sla_hours = ?, description = ?, status = ?,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = ?'
        );
        $stmt->execute([
            $companyId, $name, $category, $providerName, $deliveryMode,
            $price, $durationDays, $slaHours, $description, $status, $id,
        ]);

        return ['status' => 200, 'data' => ['service' => $this->findOne($pdo, $id)]];
    }

    public function destroy(int $id): array
    {
        $pdo = Database::connection();
        $existing = $this->findOne($pdo, $id);
        if (!$existing) {
            return ['status' => 404, 'data' => ['error' => 'Servico nao encontrado.']];
        }
        $pdo->prepare('DELETE FROM services WHERE id = ?')->execute([$id]);
        return ['status' => 200, 'data' => ['deleted' => true, 'id' => $id]];
    }

    private function findOne(PDO $pdo, int $id): ?array
    {
        $stmt = $pdo->prepare(
            'SELECT s.*, c.name AS company_name
             FROM services s
             LEFT JOIN companies c ON c.id = s.company_id
             WHERE s.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }
}
