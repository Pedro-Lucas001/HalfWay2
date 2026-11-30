<?php
declare(strict_types=1);

namespace HalfWay2\Chatbot;

use HalfWay2\Config\Database;
use PDO;

/**
 * [Secao 1 - Execucao de Tarefas / Integracao com Back-End]
 * Traduz intencoes e slots do agente em operacoes reais no banco de dados
 * (listagem filtrada, criacao e remocao de Vagas/Itens, Servicos, Empresas e RPA).
 */
final class TaskExecutor
{
    private PDO $pdo;
    private CognitiveServices $cognitive;
    private RpaEngine $rpa;

    public function __construct(CognitiveServices $cognitive, RpaEngine $rpa)
    {
        $this->pdo = Database::connection();
        $this->cognitive = $cognitive;
        $this->rpa = $rpa;
    }

    public function execute(string $intent, array $slots, ?array $user): array
    {
        return match ($intent) {
            'list_items' => $this->listItems($slots),
            'create_item' => $this->createItem($slots, $user),
            'delete_item' => $this->deleteItem($slots),
            'list_services' => $this->listServices($slots),
            'create_service' => $this->createService($slots, $user),
            'list_companies' => $this->listCompanies($slots),
            'stats_overview' => $this->statsOverview(),
            'run_rpa' => $this->runRpa($slots, $user),
            default => ['ok' => true, 'type' => $intent, 'data' => []],
        };
    }

    private function listItems(array $slots): array
    {
        $where = ['1 = 1'];
        $params = [];

        if (!empty($slots['work_model'])) {
            $where[] = 'i.work_model = ?';
            $params[] = $slots['work_model'];
        }
        if (!empty($slots['seniority'])) {
            $where[] = 'i.seniority = ?';
            $params[] = $slots['seniority'];
        }
        if (!empty($slots['category'])) {
            $where[] = 'i.category = ?';
            $params[] = $slots['category'];
        }
        if (!empty($slots['amount'])) {
            $where[] = 'i.salary_max >= ?';
            $params[] = (float) $slots['amount'];
        }
        if (!empty($slots['verified_only'])) {
            $where[] = 'c.verified = 1';
        }
        if (!empty($slots['skills']) && is_array($slots['skills'])) {
            $skillClauses = [];
            foreach ($slots['skills'] as $sk) {
                $skillClauses[] = '(LOWER(i.skills) LIKE ? OR LOWER(i.title) LIKE ?)';
                $like = '%' . strtolower((string) $sk) . '%';
                $params[] = $like;
                $params[] = $like;
            }
            $where[] = '(' . implode(' OR ', $skillClauses) . ')';
        }

        $sql = 'SELECT i.id, i.title, i.category, i.work_model, i.seniority, i.contract_type,
                       i.salary_min, i.salary_max, i.location, i.skills, i.status, i.quality_score,
                       c.name AS company_name, c.verified AS company_verified
                FROM items i
                JOIN companies c ON c.id = i.company_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY i.quality_score DESC, i.id DESC
                LIMIT 6';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return [
            'ok' => true,
            'type' => 'list_items',
            'filters' => $slots,
            'data' => $rows,
        ];
    }

    private function createItem(array $slots, ?array $user): array
    {
        $title = trim((string) ($slots['title'] ?? ''));
        if ($title === '') {
            return ['ok' => false, 'type' => 'create_item', 'error' => 'Titulo da vaga obrigatorio.'];
        }

        $companyId = $user['company_id'] ?? null;
        if (!$companyId) {
            $companyId = (int) $this->pdo->query('SELECT id FROM companies ORDER BY verified DESC, id ASC LIMIT 1')->fetchColumn();
        }
        $compStmt = $this->pdo->prepare('SELECT id, name, verified FROM companies WHERE id = ?');
        $compStmt->execute([$companyId]);
        $company = $compStmt->fetch();

        $workModel = $slots['work_model'] ?? 'Remoto';
        $seniority = $slots['seniority'] ?? 'Pleno';
        $category = $slots['category'] ?? 'Engenharia';
        $salaryMin = (float) ($slots['salary_min'] ?? 7500);
        $salaryMax = round($salaryMin * 1.25, 2);
        $skills = !empty($slots['skills']) && is_array($slots['skills'])
            ? implode(', ', $slots['skills'])
            : 'PHP, React, SQL, Boas Praticas';
        $description = "Vaga criada via Assistente IA HalfWay2 para atuacao {$workModel} ({$seniority}) na area de {$category}, com transparencia salarial garantida.";

        $eval = $this->cognitive->scoreJobQuality([
            'salary_min' => $salaryMin,
            'salary_max' => $salaryMax,
            'description' => $description,
            'skills' => $skills,
        ], (bool) ($company['verified'] ?? true));

        $ins = $this->pdo->prepare(
            'INSERT INTO items
            (company_id, title, category, work_model, seniority, contract_type, salary_min, salary_max, location, skills, description, status, quality_score, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([
            (int) $company['id'],
            $title,
            $category,
            $workModel,
            $seniority,
            'CLT',
            $salaryMin,
            $salaryMax,
            $workModel === 'Remoto' ? 'Brasil (100% Remoto)' : 'Sao Paulo, SP',
            $skills,
            $description,
            'aberta',
            $eval['score'],
            $user ? (int) $user['id'] : null,
        ]);

        $newId = (int) $this->pdo->lastInsertId();
        return [
            'ok' => true,
            'type' => 'create_item',
            'refresh_targets' => ['items', 'stats'],
            'data' => [
                'id' => $newId,
                'title' => $title,
                'company_name' => $company['name'] ?? 'HalfWay2',
                'work_model' => $workModel,
                'seniority' => $seniority,
                'salary_min' => $salaryMin,
                'salary_max' => $salaryMax,
                'quality_score' => $eval['score'],
            ],
        ];
    }

    private function deleteItem(array $slots): array
    {
        $id = (int) ($slots['target_id'] ?? 0);
        if ($id <= 0) {
            return [
                'ok' => false,
                'type' => 'delete_item',
                'error' => 'Informe o numero/ID da vaga que deseja remover (ex.: "excluir vaga #5").',
            ];
        }

        $sel = $this->pdo->prepare('SELECT id, title FROM items WHERE id = ?');
        $sel->execute([$id]);
        $item = $sel->fetch();
        if (!$item) {
            return [
                'ok' => false,
                'type' => 'delete_item',
                'error' => "Nao encontrei nenhuma vaga com o ID #{$id}.",
            ];
        }

        $del = $this->pdo->prepare('DELETE FROM items WHERE id = ?');
        $del->execute([$id]);

        return [
            'ok' => true,
            'type' => 'delete_item',
            'refresh_targets' => ['items', 'stats'],
            'data' => $item,
        ];
    }

    private function listServices(array $slots): array
    {
        $where = ['1 = 1'];
        $params = [];

        if (!empty($slots['category'])) {
            $where[] = 'category = ?';
            $params[] = $slots['category'];
        }

        $sql = 'SELECT id, name, category, provider_name, delivery_mode, price, duration_days, sla_hours, status
                FROM services
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY id DESC
                LIMIT 6';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return [
            'ok' => true,
            'type' => 'list_services',
            'data' => $stmt->fetchAll(),
        ];
    }

    private function createService(array $slots, ?array $user): array
    {
        $name = trim((string) ($slots['name'] ?? ''));
        if ($name === '') {
            return ['ok' => false, 'type' => 'create_service', 'error' => 'Nome do servico obrigatorio.'];
        }

        $category = $slots['category'] ?? 'Divulgacao';
        $price = (float) ($slots['price'] ?? 350);
        $provider = $user['company_name'] ?? 'HalfWay2 Corporate';

        $ins = $this->pdo->prepare(
            'INSERT INTO services
            (company_id, name, category, provider_name, delivery_mode, price, duration_days, sla_hours, description, status, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([
            $user['company_id'] ?? null,
            $name,
            $category,
            $provider,
            'Online',
            $price,
            15,
            24,
            "Servico corporativo cadastrado via Assistente IA HalfWay2 na categoria {$category}.",
            'ativo',
            $user ? (int) $user['id'] : null,
        ]);

        return [
            'ok' => true,
            'type' => 'create_service',
            'refresh_targets' => ['services', 'stats'],
            'data' => [
                'id' => (int) $this->pdo->lastInsertId(),
                'name' => $name,
                'category' => $category,
                'price' => $price,
                'provider_name' => $provider,
            ],
        ];
    }

    private function listCompanies(array $slots): array
    {
        $sql = 'SELECT c.id, c.name, c.sector, c.size, c.city, c.state, c.verified,
                       (SELECT COUNT(*) FROM items i WHERE i.company_id = c.id AND i.status = "aberta") AS open_jobs
                FROM companies c';
        if (!empty($slots['verified_only'])) {
            $sql .= ' WHERE c.verified = 1';
        }
        $sql .= ' ORDER BY c.verified DESC, c.id DESC LIMIT 6';

        return [
            'ok' => true,
            'type' => 'list_companies',
            'data' => $this->pdo->query($sql)->fetchAll(),
        ];
    }

    private function statsOverview(): array
    {
        return [
            'ok' => true,
            'type' => 'stats_overview',
            'data' => [
                'companies_total' => (int) $this->pdo->query('SELECT COUNT(*) FROM companies')->fetchColumn(),
                'companies_verified' => (int) $this->pdo->query('SELECT COUNT(*) FROM companies WHERE verified = 1')->fetchColumn(),
                'items_total' => (int) $this->pdo->query('SELECT COUNT(*) FROM items')->fetchColumn(),
                'items_open' => (int) $this->pdo->query("SELECT COUNT(*) FROM items WHERE status = 'aberta'")->fetchColumn(),
                'services_total' => (int) $this->pdo->query('SELECT COUNT(*) FROM services')->fetchColumn(),
                'services_active' => (int) $this->pdo->query("SELECT COUNT(*) FROM services WHERE status = 'ativo'")->fetchColumn(),
                'rpa_runs' => (int) $this->pdo->query('SELECT COUNT(*) FROM rpa_jobs')->fetchColumn(),
                'avg_quality_score' => round((float) $this->pdo->query('SELECT COALESCE(AVG(quality_score), 0) FROM items')->fetchColumn(), 1),
            ],
        ];
    }

    private function runRpa(array $slots, ?array $user): array
    {
        $workflow = $slots['rpa_workflow'] ?? 'audit_jobs';
        $res = $this->rpa->execute($workflow, $user ? (int) $user['id'] : null, 'chatbot');
        return [
            'ok' => true,
            'type' => 'run_rpa',
            'refresh_targets' => ['items', 'companies', 'rpa', 'stats'],
            'data' => $res,
        ];
    }
}
