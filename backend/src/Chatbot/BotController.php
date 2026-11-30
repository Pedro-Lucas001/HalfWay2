<?php
declare(strict_types=1);

namespace HalfWay2\Chatbot;

use HalfWay2\Config\Database;
use PDO;

/**
 * [Secao 2 - Intermediario de Bot / Controlador + Banco de Dados e Registro]
 * Coordena todo o ciclo de vida de uma interacao de chatbot atravessando
 * todas as camadas (1, 2 e 3) e persistindo auditoria completa no banco de dados.
 */
final class BotController
{
    private InputValidator $inputValidator;
    private MessageBroker $broker;
    private CognitiveServices $cognitive;
    private NlpEngine $nlp;
    private DialogueManager $dialogue;
    private RpaEngine $rpa;
    private TaskExecutor $taskExecutor;
    private AgentOrchestrator $orchestrator;
    private NlgEngine $nlg;
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::connection();
        $this->inputValidator = new InputValidator();
        $this->broker = new MessageBroker();
        $this->cognitive = new CognitiveServices();
        $this->nlp = new NlpEngine();
        $this->dialogue = new DialogueManager();
        $this->rpa = new RpaEngine($this->cognitive);
        $this->taskExecutor = new TaskExecutor($this->cognitive, $this->rpa);
        $this->orchestrator = new AgentOrchestrator($this->taskExecutor);
        $this->nlg = new NlgEngine();
    }

    public function handleMessage(array $rawPayload, ?array $user): array
    {
        // 1. Aceitacao de Input
        $accepted = $this->inputValidator->accept($rawPayload);
        if (empty($accepted['valid'])) {
            return ['error' => $accepted['error'], 'status' => 422];
        }

        // 2. Intermediario de Mensagem (Envelope de Entrada)
        $inbound = $this->broker->createInboundEnvelope($accepted, $user);

        // 3. Processamento de Linguagem Natural + Servicos Cognitivos
        $nlpResult = $this->nlp->analyze($accepted['text'], $this->cognitive);

        // 4. Gerenciamento de Dialogo (Estado Multi-Turno)
        $session = $this->dialogue->loadSession($accepted['session_id'], $user ? (int) $user['id'] : null);
        $decision = $this->dialogue->resolveTurn($session, $nlpResult, $accepted['text']);
        $this->dialogue->saveSession(
            $accepted['session_id'],
            $user ? (int) $user['id'] : null,
            $decision['context'],
            $decision['active_flow']
        );

        // 5. Orquestracao de Agente de IA + Execucao de Tarefas / RPA
        $orchestration = $this->orchestrator->orchestrate($decision, $nlpResult, $accepted['text'], $user);

        // 6. Gerador de Linguagem Natural (Output)
        $nlgResponse = $this->nlg->generate($decision, $orchestration, $nlpResult, $user);

        $effectiveIntent = $decision['intent'] ?: $nlpResult['intent'];
        $effectiveConfidence = ($decision['intent'] !== $nlpResult['intent'] && $decision['intent'] !== 'fallback')
            ? 0.95
            : $nlpResult['confidence'];

        $pipelineTrace = [
            'input' => [
                'channel' => $accepted['channel'],
                'input_type' => $accepted['input_type'],
                'char_count' => $accepted['char_count'],
            ],
            'nlp' => [
                'intent' => $effectiveIntent,
                'confidence' => $effectiveConfidence,
                'tokens' => $nlpResult['token_count'],
                'entities' => $nlpResult['entities'],
            ],
            'cognitive' => $nlpResult['cognition'],
            'dialogue' => [
                'mode' => $decision['mode'],
                'active_flow' => $decision['active_flow'],
                'waiting_slot' => $decision['waiting_slot'] ?? null,
            ],
            'orchestrator' => [
                'provider' => $orchestration['provider'],
                'llm_configured' => $orchestration['llm_configured'],
                'steps' => $orchestration['plan_steps'],
            ],
        ];

        // 7. Intermediario de Mensagem (Envelope de Saida)
        $outbound = $this->broker->createOutboundEnvelope($inbound, $nlgResponse, $pipelineTrace);

        // 8. Banco de Dados e Registro (Persistencia de Auditoria)
        $this->logMessage(
            $accepted['session_id'],
            $inbound['correlation_id'],
            'user',
            $accepted['text'],
            $nlpResult['intent'],
            $nlpResult['confidence'],
            $nlpResult['cognition']['sentiment'],
            $nlpResult['entities'],
            [],
            0
        );
        $this->logMessage(
            $accepted['session_id'],
            $inbound['correlation_id'],
            'bot',
            $outbound['reply'],
            $decision['intent'],
            $nlpResult['confidence'],
            $nlpResult['cognition']['sentiment'],
            $nlpResult['entities'],
            $pipelineTrace,
            $outbound['latency_ms']
        );

        return ['status' => 200, 'data' => $outbound];
    }

    public function getHistory(string $sessionId, int $limit = 40): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, session_id, correlation_id, sender, message, intent, confidence, sentiment, entities_json, pipeline_trace_json, latency_ms, created_at
             FROM chat_messages
             WHERE session_id = ?
             ORDER BY id ASC
             LIMIT ?'
        );
        $stmt->bindValue(1, $sessionId);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        foreach ($rows as &$r) {
            $r['entities'] = json_decode((string) $r['entities_json'], true) ?: [];
            $r['pipeline'] = json_decode((string) $r['pipeline_trace_json'], true) ?: [];
            unset($r['entities_json'], $r['pipeline_trace_json']);
        }
        return $rows;
    }

    public function getRecentLogs(int $limit = 20): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, session_id, correlation_id, sender, message, intent, confidence, sentiment, latency_ms, created_at
             FROM chat_messages
             ORDER BY id DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function resetSession(string $sessionId): void
    {
        $this->dialogue->resetSession($sessionId);
    }

    public function rpaEngine(): RpaEngine
    {
        return $this->rpa;
    }

    public function cognitiveServices(): CognitiveServices
    {
        return $this->cognitive;
    }

    private function logMessage(
        string $sessionId,
        string $correlationId,
        string $sender,
        string $message,
        ?string $intent,
        ?float $confidence,
        ?string $sentiment,
        array $entities,
        array $pipelineTrace,
        int $latencyMs
    ): void {
        $stmt = $this->pdo->prepare(
            'INSERT INTO chat_messages
            (session_id, correlation_id, sender, message, intent, confidence, sentiment, entities_json, pipeline_trace_json, latency_ms)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $sessionId,
            $correlationId,
            $sender,
            $message,
            $intent,
            $confidence,
            $sentiment,
            json_encode($entities, JSON_UNESCAPED_UNICODE),
            json_encode($pipelineTrace, JSON_UNESCAPED_UNICODE),
            $latencyMs,
        ]);
    }
}
