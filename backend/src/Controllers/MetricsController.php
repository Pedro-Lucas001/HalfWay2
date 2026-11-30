<?php
declare(strict_types=1);

namespace HalfWay2\Controllers;

use HalfWay2\Config\Database;

final class MetricsController
{
    public function stats(): array
    {
        $pdo = Database::connection();

        return [
            'status' => 200,
            'data' => [
                'companies_total' => (int) $pdo->query('SELECT COUNT(*) FROM companies')->fetchColumn(),
                'companies_verified' => (int) $pdo->query('SELECT COUNT(*) FROM companies WHERE verified = 1')->fetchColumn(),
                'items_total' => (int) $pdo->query('SELECT COUNT(*) FROM items')->fetchColumn(),
                'items_open' => (int) $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'aberta'")->fetchColumn(),
                'items_remote' => (int) $pdo->query("SELECT COUNT(*) FROM items WHERE work_model = 'Remoto' AND status = 'aberta'")->fetchColumn(),
                'services_total' => (int) $pdo->query('SELECT COUNT(*) FROM services')->fetchColumn(),
                'services_active' => (int) $pdo->query("SELECT COUNT(*) FROM services WHERE status = 'ativo'")->fetchColumn(),
                'avg_quality_score' => round((float) $pdo->query('SELECT COALESCE(AVG(quality_score), 0) FROM items')->fetchColumn(), 1),
                'chat_messages_total' => (int) $pdo->query('SELECT COUNT(*) FROM chat_messages')->fetchColumn(),
                'rpa_jobs_total' => (int) $pdo->query('SELECT COUNT(*) FROM rpa_jobs')->fetchColumn(),
                'db_driver' => Database::driver(),
            ],
        ];
    }
}
