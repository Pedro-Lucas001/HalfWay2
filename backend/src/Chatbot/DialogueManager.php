<?php
declare(strict_types=1);

namespace HalfWay2\Chatbot;

use HalfWay2\Config\Database;
use PDO;

/**
 * [Secao 1 - Gerenciamento de Dialogo]
 * Mantem o estado conversacional multi-turno (slot-filling) e memoria
 * de contexto por sessao persistida no banco de dados.
 */
final class DialogueManager
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::connection();
    }

    public function loadSession(string $sessionId, ?int $userId): array
    {
        $stmt = $this->pdo->prepare('SELECT id, user_id, context_json, active_flow FROM chat_sessions WHERE id = ?');
        $stmt->execute([$sessionId]);
        $row = $stmt->fetch();

        if (!$row) {
            $ins = $this->pdo->prepare(
                'INSERT INTO chat_sessions (id, user_id, context_json, active_flow) VALUES (?, ?, ?, ?)'
            );
            $ins->execute([$sessionId, $userId, '{}', null]);
            return [
                'id' => $sessionId,
                'user_id' => $userId,
                'context' => [],
                'active_flow' => null,
            ];
        }

        $context = json_decode((string) $row['context_json'], true);
        return [
            'id' => $row['id'],
            'user_id' => $row['user_id'] ? (int) $row['user_id'] : $userId,
            'context' => is_array($context) ? $context : [],
            'active_flow' => $row['active_flow'],
        ];
    }

    public function saveSession(string $sessionId, ?int $userId, array $context, ?string $activeFlow): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE chat_sessions SET user_id = COALESCE(?, user_id), context_json = ?, active_flow = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?'
        );
        $stmt->execute([
            $userId,
            json_encode($context, JSON_UNESCAPED_UNICODE),
            $activeFlow,
            $sessionId,
        ]);
    }

    public function resetSession(string $sessionId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE chat_sessions SET context_json = ?, active_flow = NULL, updated_at = CURRENT_TIMESTAMP WHERE id = ?'
        );
        $stmt->execute(['{}', $sessionId]);
    }

    /**
     * Decide a proxima acao de dialogo considerando fluxos guiados multi-turno
     * (ex.: criacao passo a passo de Vaga/Item ou Servico pelo chat).
     */
    public function resolveTurn(array $session, array $nlp, string $rawText): array
    {
        $activeFlow = $session['active_flow'];
        $context = $session['context'];
        $intent = $nlp['intent'];

        if ($intent === 'cancel_flow') {
            return [
                'mode' => 'flow_cancelled',
                'intent' => 'cancel_flow',
                'active_flow' => null,
                'context' => ['last_intent' => 'cancel_flow'],
                'slots' => [],
            ];
        }

        // Continua fluxo multi-turno de criacao de vaga (item)
        if ($activeFlow === 'create_item_wizard') {
            return $this->advanceCreateItemWizard($context, $nlp, $rawText);
        }

        // Continua fluxo multi-turno de criacao de servico
        if ($activeFlow === 'create_service_wizard') {
            return $this->advanceCreateServiceWizard($context, $nlp, $rawText);
        }

        // Inicia fluxo guiado se o usuario quer criar vaga sem fornecer todos os dados
        if ($intent === 'create_item') {
            $slots = [
                'title' => $nlp['entities']['quoted_title'] ?? null,
                'work_model' => $nlp['entities']['work_model'] ?? null,
                'seniority' => $nlp['entities']['seniority'] ?? null,
                'salary_min' => $nlp['entities']['amount'] ?? null,
                'category' => $nlp['entities']['category'] ?? 'Engenharia',
            ];

            if ($slots['title'] && $slots['work_model'] && $slots['salary_min']) {
                return [
                    'mode' => 'execute_task',
                    'intent' => 'create_item',
                    'active_flow' => null,
                    'context' => array_merge($context, ['last_intent' => 'create_item']),
                    'slots' => $slots,
                ];
            }

            $nextSlot = !$slots['title'] ? 'title' : (!$slots['work_model'] ? 'work_model' : 'salary_min');
            return [
                'mode' => 'prompt_slot',
                'intent' => 'create_item',
                'active_flow' => 'create_item_wizard',
                'waiting_slot' => $nextSlot,
                'context' => array_merge($context, [
                    'wizard_slots' => $slots,
                    'waiting_slot' => $nextSlot,
                    'last_intent' => 'create_item',
                ]),
                'slots' => $slots,
            ];
        }

        // Inicia fluxo guiado de criacao de servico
        if ($intent === 'create_service') {
            $slots = [
                'name' => $nlp['entities']['quoted_title'] ?? null,
                'category' => $nlp['entities']['category'] ?? 'Divulgacao',
                'price' => $nlp['entities']['amount'] ?? null,
            ];

            if ($slots['name'] && $slots['price']) {
                return [
                    'mode' => 'execute_task',
                    'intent' => 'create_service',
                    'active_flow' => null,
                    'context' => array_merge($context, ['last_intent' => 'create_service']),
                    'slots' => $slots,
                ];
            }

            $nextSlot = !$slots['name'] ? 'name' : 'price';
            return [
                'mode' => 'prompt_slot',
                'intent' => 'create_service',
                'active_flow' => 'create_service_wizard',
                'waiting_slot' => $nextSlot,
                'context' => array_merge($context, [
                    'wizard_slots' => $slots,
                    'waiting_slot' => $nextSlot,
                    'last_intent' => 'create_service',
                ]),
                'slots' => $slots,
            ];
        }

        // Fluxo padrao single-turn com memoria de filtros
        $updatedContext = array_merge($context, [
            'last_intent' => $intent,
            'last_entities' => $nlp['entities'],
            'turn_count' => ((int) ($context['turn_count'] ?? 0)) + 1,
        ]);

        return [
            'mode' => 'execute_task',
            'intent' => $intent,
            'active_flow' => null,
            'context' => $updatedContext,
            'slots' => $nlp['entities'],
        ];
    }

    private function advanceCreateItemWizard(array $context, array $nlp, string $rawText): array
    {
        $slots = $context['wizard_slots'] ?? [];
        $waiting = $context['waiting_slot'] ?? 'title';

        if ($waiting === 'title') {
            $slots['title'] = trim($rawText, " \"'");
            if (empty($slots['work_model']) && !empty($nlp['entities']['work_model'])) {
                $slots['work_model'] = $nlp['entities']['work_model'];
            }
            if (empty($slots['seniority']) && !empty($nlp['entities']['seniority'])) {
                $slots['seniority'] = $nlp['entities']['seniority'];
            }
            $next = empty($slots['work_model']) ? 'work_model' : (empty($slots['salary_min']) ? 'salary_min' : null);
        } elseif ($waiting === 'work_model') {
            $slots['work_model'] = $nlp['entities']['work_model'] ?? 'Remoto';
            if (empty($slots['seniority']) && !empty($nlp['entities']['seniority'])) {
                $slots['seniority'] = $nlp['entities']['seniority'];
            }
            $next = empty($slots['salary_min']) ? 'salary_min' : null;
        } else {
            $slots['salary_min'] = $nlp['entities']['amount'] ?? 7500;
            $next = null;
        }

        if ($next !== null) {
            return [
                'mode' => 'prompt_slot',
                'intent' => 'create_item',
                'active_flow' => 'create_item_wizard',
                'waiting_slot' => $next,
                'context' => array_merge($context, [
                    'wizard_slots' => $slots,
                    'waiting_slot' => $next,
                ]),
                'slots' => $slots,
            ];
        }

        unset($context['wizard_slots'], $context['waiting_slot']);
        return [
            'mode' => 'execute_task',
            'intent' => 'create_item',
            'active_flow' => null,
            'context' => array_merge($context, ['last_intent' => 'create_item']),
            'slots' => $slots,
        ];
    }

    private function advanceCreateServiceWizard(array $context, array $nlp, string $rawText): array
    {
        $slots = $context['wizard_slots'] ?? [];
        $waiting = $context['waiting_slot'] ?? 'name';

        if ($waiting === 'name') {
            $slots['name'] = trim($rawText, " \"'");
            if (!empty($nlp['entities']['amount'])) {
                $slots['price'] = $nlp['entities']['amount'];
            }
            $next = empty($slots['price']) ? 'price' : null;
        } else {
            $slots['price'] = $nlp['entities']['amount'] ?? 350;
            $next = null;
        }

        if ($next !== null) {
            return [
                'mode' => 'prompt_slot',
                'intent' => 'create_service',
                'active_flow' => 'create_service_wizard',
                'waiting_slot' => $next,
                'context' => array_merge($context, [
                    'wizard_slots' => $slots,
                    'waiting_slot' => $next,
                ]),
                'slots' => $slots,
            ];
        }

        unset($context['wizard_slots'], $context['waiting_slot']);
        return [
            'mode' => 'execute_task',
            'intent' => 'create_service',
            'active_flow' => null,
            'context' => array_merge($context, ['last_intent' => 'create_service']),
            'slots' => $slots,
        ];
    }
}
