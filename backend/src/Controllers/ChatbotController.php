<?php
declare(strict_types=1);

namespace HalfWay2\Controllers;

use HalfWay2\Chatbot\BotController;
use HalfWay2\Config\Database;
use HalfWay2\Config\Env;

final class ChatbotController
{
    private BotController $bot;

    public function __construct()
    {
        $this->bot = new BotController();
    }

    public function message(array $body, ?array $user): array
    {
        return $this->bot->handleMessage($body, $user);
    }

    public function history(array $query): array
    {
        $sessionId = trim((string) ($query['session_id'] ?? ''));
        if ($sessionId === '') {
            return ['status' => 200, 'data' => ['messages' => []]];
        }
        return [
            'status' => 200,
            'data' => ['messages' => $this->bot->getHistory($sessionId)],
        ];
    }

    public function reset(array $body): array
    {
        $sessionId = trim((string) ($body['session_id'] ?? ''));
        if ($sessionId !== '') {
            $this->bot->resetSession($sessionId);
        }
        return ['status' => 200, 'data' => ['reset' => true, 'session_id' => $sessionId]];
    }

    public function logs(): array
    {
        return [
            'status' => 200,
            'data' => [
                'logs' => $this->bot->getRecentLogs(25),
                'rpa_catalog' => $this->bot->rpaEngine()->listCatalog(),
                'rpa_jobs' => $this->bot->rpaEngine()->recentJobs(15),
                'architecture' => [
                    'db_driver' => Database::driver(),
                    'llm_provider' => Env::get('LLM_PROVIDER', 'local'),
                    'layers' => [
                        'Logica Principal' => [
                            'Aceitacao de Input (InputValidator)',
                            'Processamento de Linguagem Natural - PLN (NlpEngine)',
                            'Gerenciamento de Dialogo Multi-Turno (DialogueManager)',
                            'Execucao de Tarefas / Integracao Back-End (TaskExecutor)',
                            'Gerador de Linguagem Natural (NlgEngine)',
                            'Renderizacao Responsiva (ChatbotWidget React)',
                        ],
                        'Infraestrutura & Interface' => [
                            'Interface do Usuario Front-End (React + CSS)',
                            'Intermediario de Mensagem (MessageBroker)',
                            'Intermediario de Bot / Controlador (BotController)',
                            'Banco de Dados e Registro (PDO SQLite/MySQL)',
                        ],
                        'Aspectos Avancados' => [
                            'Orquestracao de Agente de IA (AgentOrchestrator)',
                            'Servicos Cognitivos (CognitiveServices)',
                            'Integracao RPA (RpaEngine)',
                        ],
                    ],
                ],
            ],
        ];
    }

    public function triggerRpa(array $body, ?array $user): array
    {
        $workflow = trim((string) ($body['workflow_key'] ?? 'audit_jobs'));
        $result = $this->bot->rpaEngine()->execute(
            $workflow,
            $user ? (int) $user['id'] : null,
            'panel'
        );
        return ['status' => 200, 'data' => ['job' => $result]];
    }
}
