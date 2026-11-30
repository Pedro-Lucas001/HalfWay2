<?php
declare(strict_types=1);

namespace HalfWay2\Controllers;

use HalfWay2\Chatbot\CognitiveServices;
use HalfWay2\Config\Database;
use PDO;

/**
 * CRUD (Itens): Vagas de Emprego divulgadas pelas empresas com filtros
 * avancados anti-spam (modalidade, senioridade, salario minimo, empresa verificada).
 */
final class ItemController
{
    public function index(array $query): array
    {
        $pdo = Database::connection();
        $where = ['1 = 1'];
        $params = [];

        if (!empty($query['search'])) {
            $like = '%' . strtolower(trim((string) $query['search'])) . '%';
            $where[] = '(LOWER(i.title) LIKE ? OR LOWER(i.skills) LIKE ? OR LOWER(i.description) LIKE ? OR LOWER(c.name) LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        if (!empty($query['work_model'])) {
            $where[] = 'i.work_model = ?';
            $params[] = (string) $query['work_model'];
        }
        if (!empty($query['seniority'])) {
            $where[] = 'i.seniority = ?';
            $params[] = (string) $query['seniority'];
        }
        if (!empty($query['category'])) {
            $where[] = 'i.category = ?';
            $params[] = (string) $query['category'];
        }
        if (!empty($query['status'])) {
            $where[] = 'i.status = ?';
            $params[] = (string) $query['status'];
        }
        if (!empty($query['company_id'])) {
            $where[] = 'i.company_id = ?';
            $params[] = (int) $query['company_id'];
        }
        if (!empty($query['min_salary'])) {
            $where[] = 'i.salary_max >= ?';
            $params[] = (float) $query['min_salary'];
        }
        if (!empty($query['verified_only']) && ($query['verified_only'] === '1' || $query['verified_only'] === 'true')) {
            $where[] = 'c.verified = 1';
        }

        $sql = 'SELECT i.*, c.name AS company_name, c.sector AS company_sector, c.verified AS company_verified
                FROM items i
                JOIN companies c ON c.id = i.company_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY i.id DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return ['status' => 200, 'data' => ['items' => $stmt->fetchAll()]];
    }

    public function show(int $id): array
    {
        $pdo = Database::connection();
        $item = $this->findOne($pdo, $id);
        if (!$item) {
            return ['status' => 404, 'data' => ['error' => 'Vaga (item) nao encontrada.']];
        }
        return ['status' => 200, 'data' => ['item' => $item]];
    }

    public function store(array $body, array $user): array
    {
        $title = trim((string) ($body['title'] ?? ''));
        $companyId = (int) ($body['company_id'] ?? ($user['company_id'] ?? 0));
        $category = trim((string) ($body['category'] ?? 'Engenharia'));
        $workModel = trim((string) ($body['work_model'] ?? 'Remoto'));
        $seniority = trim((string) ($body['seniority'] ?? 'Pleno'));
        $contractType = trim((string) ($body['contract_type'] ?? 'CLT'));
        $salaryMin = (float) ($body['salary_min'] ?? 0);
        $salaryMax = (float) ($body['salary_max'] ?? 0);
        $location = trim((string) ($body['location'] ?? ($workModel === 'Remoto' ? 'Brasil (100% Remoto)' : 'Sao Paulo, SP')));
        $skills = trim((string) ($body['skills'] ?? ''));
        $description = trim((string) ($body['description'] ?? ''));
        $status = trim((string) ($body['status'] ?? 'aberta'));

        if ($title === '' || $description === '') {
            return ['status' => 422, 'data' => ['error' => 'Informe o titulo e a descricao da vaga.']];
        }
        if ($salaryMax > 0 && $salaryMin > $salaryMax) {
            return ['status' => 422, 'data' => ['error' => 'O salario minimo nao pode ser maior que o salario maximo.']];
        }

        $pdo = Database::connection();
        if ($companyId <= 0) {
            $companyId = (int) $pdo->query('SELECT id FROM companies ORDER BY id ASC LIMIT 1')->fetchColumn();
        }
        $compStmt = $pdo->prepare('SELECT id, verified FROM companies WHERE id = ?');
        $compStmt->execute([$companyId]);
        $company = $compStmt->fetch();
        if (!$company) {
            return ['status' => 422, 'data' => ['error' => 'Selecione uma empresa valida para publicar a vaga.']];
        }

        $cognitive = new CognitiveServices();
        $eval = $cognitive->scoreJobQuality([
            'salary_min' => $salaryMin,
            'salary_max' => $salaryMax > 0 ? $salaryMax : $salaryMin,
            'description' => $description,
            'skills' => $skills,
        ], (bool) $company['verified']);

        $stmt = $pdo->prepare(
            'INSERT INTO items
            (company_id, title, category, work_model, seniority, contract_type, salary_min, salary_max, location, skills, description, status, quality_score, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $companyId,
            $title,
            $category,
            $workModel,
            $seniority,
            $contractType,
            $salaryMin,
            $salaryMax > 0 ? $salaryMax : $salaryMin,
            $location,
            $skills,
            $description,
            $status,
            $eval['score'],
            (int) $user['id'],
        ]);

        $id = (int) $pdo->lastInsertId();
        return ['status' => 201, 'data' => ['item' => $this->findOne($pdo, $id)]];
    }

    public function update(int $id, array $body): array
    {
        $pdo = Database::connection();
        $existing = $this->findOne($pdo, $id);
        if (!$existing) {
            return ['status' => 404, 'data' => ['error' => 'Vaga (item) nao encontrada.']];
        }

        $companyId = (int) ($body['company_id'] ?? $existing['company_id']);
        $title = trim((string) ($body['title'] ?? $existing['title']));
        $category = trim((string) ($body['category'] ?? $existing['category']));
        $workModel = trim((string) ($body['work_model'] ?? $existing['work_model']));
        $seniority = trim((string) ($body['seniority'] ?? $existing['seniority']));
        $contractType = trim((string) ($body['contract_type'] ?? $existing['contract_type']));
        $salaryMin = isset($body['salary_min']) ? (float) $body['salary_min'] : (float) $existing['salary_min'];
        $salaryMax = isset($body['salary_max']) ? (float) $body['salary_max'] : (float) $existing['salary_max'];
        $location = trim((string) ($body['location'] ?? $existing['location']));
        $skills = trim((string) ($body['skills'] ?? $existing['skills']));
        $description = trim((string) ($body['description'] ?? $existing['description']));
        $status = trim((string) ($body['status'] ?? $existing['status']));

        $compStmt = $pdo->prepare('SELECT verified FROM companies WHERE id = ?');
        $compStmt->execute([$companyId]);
        $verified = (bool) ($compStmt->fetchColumn() ?: false);

        $cognitive = new CognitiveServices();
        $eval = $cognitive->scoreJobQuality([
            'salary_min' => $salaryMin,
            'salary_max' => $salaryMax,
            'description' => $description,
            'skills' => $skills,
        ], $verified);

        $stmt = $pdo->prepare(
            'UPDATE items
             SET company_id = ?, title = ?, category = ?, work_model = ?, seniority = ?, contract_type = ?,
                 salary_min = ?, salary_max = ?, location = ?, skills = ?, description = ?, status = ?,
                 quality_score = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ?'
        );
        $stmt->execute([
            $companyId, $title, $category, $workModel, $seniority, $contractType,
            $salaryMin, $salaryMax, $location, $skills, $description, $status,
            $eval['score'], $id,
        ]);

        return ['status' => 200, 'data' => ['item' => $this->findOne($pdo, $id)]];
    }

    public function destroy(int $id): array
    {
        $pdo = Database::connection();
        $existing = $this->findOne($pdo, $id);
        if (!$existing) {
            return ['status' => 404, 'data' => ['error' => 'Vaga (item) nao encontrada.']];
        }
        $pdo->prepare('DELETE FROM items WHERE id = ?')->execute([$id]);
        return ['status' => 200, 'data' => ['deleted' => true, 'id' => $id]];
    }

    private function findOne(PDO $pdo, int $id): ?array
    {
        $stmt = $pdo->prepare(
            'SELECT i.*, c.name AS company_name, c.sector AS company_sector, c.verified AS company_verified
             FROM items i
             JOIN companies c ON c.id = i.company_id
             WHERE i.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }
}
