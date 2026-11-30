<?php
declare(strict_types=1);

namespace HalfWay2\Chatbot;

/**
 * [Secao 1 - Aceitacao de Input]
 * Responsavel por receber, higienizar, classificar e validar entradas
 * provenientes da interface web, API ou acoes rapidas do usuario.
 */
final class InputValidator
{
    public const MAX_LENGTH = 1000;

    public function accept(array $rawPayload): array
    {
        $rawText = isset($rawPayload['message']) ? (string) $rawPayload['message'] : '';
        $channel = isset($rawPayload['channel']) ? strtolower(trim((string) $rawPayload['channel'])) : 'web_chat';
        $inputType = isset($rawPayload['input_type']) ? strtolower(trim((string) $rawPayload['input_type'])) : 'text';
        $sessionId = isset($rawPayload['session_id']) ? trim((string) $rawPayload['session_id']) : '';

        // Remove caracteres de controle mantendo quebras de linha e acentuacao UTF-8
        $sanitized = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $rawText) ?? '';
        $sanitized = trim(preg_replace('/\s+/u', ' ', $sanitized) ?? '');

        if ($sanitized === '') {
            return [
                'valid' => false,
                'error' => 'A mensagem nao pode estar vazia.',
            ];
        }

        if (mb_strlen($sanitized, 'UTF-8') > self::MAX_LENGTH) {
            $sanitized = mb_substr($sanitized, 0, self::MAX_LENGTH, 'UTF-8');
        }

        if ($sessionId === '' || !preg_match('/^[a-zA-Z0-9_-]{6,64}$/', $sessionId)) {
            $sessionId = 'sess_' . bin2hex(random_bytes(8));
        }

        return [
            'valid' => true,
            'text' => $sanitized,
            'channel' => in_array($channel, ['web_chat', 'quick_action', 'api'], true) ? $channel : 'web_chat',
            'input_type' => in_array($inputType, ['text', 'command', 'chip'], true) ? $inputType : 'text',
            'session_id' => $sessionId,
            'char_count' => mb_strlen($sanitized, 'UTF-8'),
            'accepted_at' => gmdate('c'),
        ];
    }
}
