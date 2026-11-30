<?php
declare(strict_types=1);

namespace HalfWay2\Chatbot;

/**
 * [Secao 2 - Intermediario de Mensagem]
 * Encapsula mensagens em um envelope padronizado com Correlation ID,
 * roteamento de canal, registro de latencia e metadados de transporte.
 */
final class MessageBroker
{
    public function createInboundEnvelope(array $acceptedInput, ?array $user): array
    {
        return [
            'correlation_id' => 'msg_' . bin2hex(random_bytes(6)),
            'direction' => 'inbound',
            'session_id' => $acceptedInput['session_id'],
            'channel' => $acceptedInput['channel'],
            'input_type' => $acceptedInput['input_type'],
            'user_id' => $user ? (int) $user['id'] : null,
            'user_name' => $user['name'] ?? 'Visitante',
            'user_role' => $user['role'] ?? 'guest',
            'payload' => [
                'text' => $acceptedInput['text'],
                'char_count' => $acceptedInput['char_count'],
            ],
            'timestamp' => gmdate('c'),
            'started_at_ms' => (int) round(microtime(true) * 1000),
        ];
    }

    public function createOutboundEnvelope(
        array $inboundEnvelope,
        array $nlgResponse,
        array $pipelineTrace
    ): array {
        $nowMs = (int) round(microtime(true) * 1000);
        $latencyMs = max(1, $nowMs - (int) $inboundEnvelope['started_at_ms']);

        return [
            'correlation_id' => $inboundEnvelope['correlation_id'],
            'direction' => 'outbound',
            'session_id' => $inboundEnvelope['session_id'],
            'channel' => $inboundEnvelope['channel'],
            'reply' => $nlgResponse['text'],
            'cards' => $nlgResponse['cards'] ?? [],
            'suggestions' => $nlgResponse['suggestions'] ?? [],
            'action_performed' => $nlgResponse['action_performed'] ?? null,
            'refresh_targets' => $nlgResponse['refresh_targets'] ?? [],
            'latency_ms' => $latencyMs,
            'pipeline' => $pipelineTrace,
            'timestamp' => gmdate('c'),
        ];
    }
}
