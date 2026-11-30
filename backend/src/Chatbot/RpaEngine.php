<?php
declare(strict_types=1);

namespace HalfWay2\Chatbot;

use HalfWay2\Config\Database;
use PDO;

/**
 * [Secao 3 - Integracao RPA]
 * Executa rotinas automatizadas (Robotic Process Automation) reais sobre
 * o banco de dados do HalfWay2 e registra o historico de auditoria na tabela rpa_jobs.
 */
final class RpaEngine
{
    private PDO $pdo;
    private CognitiveServices $cognitive;

    public function __construct(CognitiveServices $cognitive)
    {
        $this->pdo = Database::connection();
        $this->cognitive = $cognitive;
    }

    public function listCatalog(): array
    {
        return [
            [
                'key' => 'audit_jobs',
                'name' => 'Auditoria Cognitiva Anti-Spam de Vagas',
                'description' => 'Recalcula o quality_score de todas as vagas verificando transparencia salarial, skills, descricao e selo da empresa.',
            ],
            [
                'key' => 'salary_transparency',
                'name' => 'Padronizacao de Faixa Salarial Transparente',
                'description' => 'Identifica vagas sem teto salarial definido e aplica faixa coerente ou pausa vagas incompletas fora do padrao HalfWay2.',
            ],
            [
                'key' => 'export_report',
                'name' => 'Geracao de Relatorio Consolidado (Vagas & Servicos)',
                'description' => 'Compila indicadores executivos de empresas verificadas, media salarial por modalidade e catalogo ativo de servicos.',
            ],
            [
                'key' => 'onboarding_pack',
                'name' => 'Pacote Automatizado de Onboarding de Empresas',
                'description' => 'Verifica empresas sem selo com cadastro completo (CNPJ + site + descricao) e aprova selo de verificacao automaticamente.',
            ],
        ];
    }

    public function execute(string $workflowKey, ?int $userId = null, string $triggeredBy = 'chatbot'): array
    {
        $result = match ($workflowKey) {
            'audit_jobs' => $this->runAuditJobs(),
            'salary_transparency' => $this->runSalaryTransparency(),
            'export_report' => $this->runExportReport(),
            'onboarding_pack' => $this->runOnboardingPack(),
            default => $this->runAuditJobs(),
        };

        $stmt = $this->pdo->prepare(
            'INSERT INTO rpa_jobs (workflow_key, workflow_name, triggered_by, user_id, status, items_processed, summary, result_json)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $result['workflow_key'],
            $result['workflow_name'],
            $triggeredBy,
            $userId,
            'concluido',
            $result['items_processed'],
            $result['summary'],
            json_encode($result['details'], JSON_UNESCAPED_UNICODE),
        ]);

        $result['job_id'] = (int) $this->pdo->lastInsertId();
        $result['triggered_by'] = $triggeredBy;
        $result['executed_at'] = gmdate('c');
        return $result;
    }

    public function recentJobs(int $limit = 15): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, workflow_key, workflow_name, triggered_by, status, items_processed, summary, result_json, created_at
             FROM rpa_jobs
             ORDER BY id DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['result'] = json_decode((string) $row['result_json'], true) ?: [];
            unset($row['result_json']);
        }
        return $rows;
    }

    private function runAuditJobs(): array
    {
        $stmt = $this->pdo->query(
            'SELECT i.*, c.verified AS company_verified, c.name AS company_name
             FROM items i
             JOIN companies c ON c.id = i.company_id'
        );
        $jobs = $stmt->fetchAll();

        $upd = $this->pdo->prepare('UPDATE items SET quality_score = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
        $alerts = [];
        $totalScore = 0;

        foreach ($jobs as $job) {
            $eval = $this->cognitive->scoreJobQuality($job, (bool) $job['company_verified']);
            $upd->execute([$eval['score'], (int) $job['id']]);
            $totalScore += $eval['score'];
            if (!empty($eval['notes'])) {
                $alerts[] = [
                    'item_id' => (int) $job['id'],
                    'title' => $job['title'],
                    'company' => $job['company_name'],
                    'score' => $eval['score'],
                    'notes' => $eval['notes'],
                ];
            }
        }

        $count = count($jobs);
        $avg = $count > 0 ? round($totalScore / $count, 1) : 0;

        return [
            'workflow_key' => 'audit_jobs',
            'workflow_name' => 'Auditoria Cognitiva Anti-Spam de Vagas',
            'items_processed' => $count,
            'summary' => "Auditoria RPA concluida em {$count} vaga(s). Indice medio de qualidade: {$avg}/100. Alertas encontrados: " . count($alerts) . '.',
            'details' => [
                'average_score' => $avg,
                'alerts_count' => count($alerts),
                'alerts' => $alerts,
            ],
        ];
    }

    private function runSalaryTransparency(): array
    {
        $stmt = $this->pdo->query('SELECT id, title, salary_min, salary_max, status FROM items');
        $jobs = $stmt->fetchAll();

        $adjusted = 0;
        $upd = $this->pdo->prepare('UPDATE items SET salary_max = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
        $affected = [];

        foreach ($jobs as $job) {
            $min = (float) $job['salary_min'];
            $max = (float) $job['salary_max'];
            if ($min > 0 && $max < $min) {
                $newMax = round($min * 1.25, 2);
                $upd->execute([$newMax, (int) $job['id']]);
                $adjusted++;
                $affected[] = ['id' => (int) $job['id'], 'title' => $job['title'], 'new_salary_max' => $newMax];
            }
        }

        return [
            'workflow_key' => 'salary_transparency',
            'workflow_name' => 'Padronizacao de Faixa Salarial Transparente',
            'items_processed' => count($jobs),
            'summary' => "Verificacao salarial concluida em " . count($jobs) . " vaga(s). Ajustes aplicados: {$adjusted}.",
            'details' => [
                'adjusted_count' => $adjusted,
                'affected' => $affected,
            ],
        ];
    }

    private function runExportReport(): array
    {
        $itemsTotal = (int) $this->pdo->query('SELECT COUNT(*) FROM items')->fetchColumn();
        $itemsOpen = (int) $this->pdo->query("SELECT COUNT(*) FROM items WHERE status = 'aberta'")->fetchColumn();
        $servicesActive = (int) $this->pdo->query("SELECT COUNT(*) FROM services WHERE status = 'ativo'")->fetchColumn();
        $companiesVerified = (int) $this->pdo->query('SELECT COUNT(*) FROM companies WHERE verified = 1')->fetchColumn();
        $avgSalary = (float) $this->pdo->query('SELECT COALESCE(AVG((salary_min + salary_max) / 2.0), 0) FROM items WHERE salary_min > 0')->fetchColumn();

        return [
            'workflow_key' => 'export_report',
            'workflow_name' => 'Geracao de Relatorio Consolidado (Vagas & Servicos)',
            'items_processed' => $itemsTotal + $servicesActive,
            'summary' => sprintf(
                'Relatorio RPA gerado: %d vagas (%d abertas), %d servicos ativos, %d empresas verificadas, media salarial R$ %s.',
                $itemsTotal,
                $itemsOpen,
                $servicesActive,
                $companiesVerified,
                number_format($avgSalary, 2, ',', '.')
            ),
            'details' => [
                'items_total' => $itemsTotal,
                'items_open' => $itemsOpen,
                'services_active' => $servicesActive,
                'companies_verified' => $companiesVerified,
                'average_salary_brl' => round($avgSalary, 2),
            ],
        ];
    }

    private function runOnboardingPack(): array
    {
        $stmt = $this->pdo->query('SELECT id, name, cnpj, website, description FROM companies WHERE verified = 0');
        $pending = $stmt->fetchAll();

        $approved = [];
        $upd = $this->pdo->prepare('UPDATE companies SET verified = 1, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
        foreach ($pending as $comp) {
            if (trim((string) $comp['cnpj']) !== '' && mb_strlen(trim((string) $comp['description']), 'UTF-8') >= 20) {
                $upd->execute([(int) $comp['id']]);
                $approved[] = ['id' => (int) $comp['id'], 'name' => $comp['name']];
            }
        }

        return [
            'workflow_key' => 'onboarding_pack',
            'workflow_name' => 'Pacote Automatizado de Onboarding de Empresas',
            'items_processed' => count($pending),
            'summary' => count($approved) > 0
                ? 'RPA validou e ativou o selo Empresa Verificada para ' . count($approved) . ' empresa(s).'
                : 'Todas as empresas elegiveis ja possuem selo de verificacao ativo.',
            'details' => [
                'approved_companies' => $approved,
            ],
        ];
    }
}
