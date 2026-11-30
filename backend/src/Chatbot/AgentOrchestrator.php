<?php
declare(strict_types=1);

namespace HalfWay2\Chatbot;

use HalfWay2\Config\Env;

/**
 * [Secao 3 - Orquestracao de Agente de IA]
 * Planeja o fluxo de execucao entre ferramentas locais (PLN, CRUD, RPA)
 * e, quando configurado via .env (LLM_PROVIDER=gemini|openai), enriquece
 * respostas abertas ou fallbacks com um modelo LLM externo, mantendo
 * degradacao elegante 100% offline.
 */
final class AgentOrchestrator
{
    private TaskExecutor $executor;

    public function __construct(TaskExecutor $executor)
    {
        $this->executor = $executor;
    }

    public function orchestrate(array $dialogueDecision, array $nlp, string $rawText, ?array $user): array
    {
        $steps = [
            '1. InputValidator -> sanitizacao concluida',
            '2. NlpEngine -> intencao=' . $nlp['intent'] . ' (' . round($nlp['confidence'] * 100) . '%)',
            '3. CognitiveServices -> sentimento=' . $nlp['cognition']['sentiment'] . ', urgencia=' . $nlp['cognition']['urgency'],
            '4. DialogueManager -> modo=' . $dialogueDecision['mode'],
        ];

        $provider = strtolower(Env::get('LLM_PROVIDER', 'local'));
        $llmUsed = false;
        $llmReply = null;
        $taskResult = ['ok' => true, 'type' => $dialogueDecision['intent'], 'data' => []];

        if ($dialogueDecision['mode'] === 'execute_task') {
            $intent = $dialogueDecision['intent'];
            if (in_array($intent, ['list_items', 'create_item', 'delete_item', 'list_services', 'create_service', 'list_companies', 'stats_overview', 'run_rpa'], true)) {
                $steps[] = '5. TaskExecutor -> executando ferramenta backend (' . $intent . ')';
                $taskResult = $this->executor->execute($intent, $dialogueDecision['slots'], $user);
            } elseif ($intent === 'fallback' && $provider !== 'local') {
                $steps[] = "5. AgentOrchestrator -> consultando provedor LLM ({$provider})";
                $llmReply = $this->callOptionalLlm($provider, $rawText);
                $llmUsed = $llmReply !== null;
            } else {
                $steps[] = '5. AgentOrchestrator -> resposta conversacional direta';
            }
        } else {
            $steps[] = '5. AgentOrchestrator -> aguardando slot (' . ($dialogueDecision['waiting_slot'] ?? 'nenhum') . ')';
        }

        $steps[] = '6. NlgEngine -> gerando resposta estruturada e responsiva';

        return [
            'provider' => $llmUsed ? $provider : 'local-pln-php',
            'llm_configured' => $provider !== 'local',
            'llm_used' => $llmUsed,
            'llm_reply' => $llmReply,
            'task_result' => $taskResult,
            'plan_steps' => $steps,
        ];
    }

    private function callOptionalLlm(string $provider, string $userMessage): ?string
    {
        if (!function_exists('curl_init')) {
            return null;
        }

        $systemPrompt = 'Voce e o Assistente IA da plataforma HalfWay2 (um LinkedIn melhorado e filtrado focado em empresas verificadas, vagas com transparencia salarial e servicos de recrutamento/carreira). Responda em portugues do Brasil de forma concisa, util e profissional.';

        if ($provider === 'gemini') {
            $apiKey = Env::get('GEMINI_API_KEY');
            if ($apiKey === '') {
                return null;
            }
            $model = Env::get('GEMINI_MODEL', 'gemini-2.0-flash');
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($apiKey);
            $payload = [
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [['text' => $systemPrompt . "\n\nUsuario: " . $userMessage]],
                    ],
                ],
            ];
            $res = $this->httpPostJson($url, $payload);
            return $res['candidates'][0]['content']['parts'][0]['text'] ?? null;
        }

        if ($provider === 'openai') {
            $apiKey = Env::get('OPENAI_API_KEY');
            if ($apiKey === '') {
                return null;
            }
            $model = Env::get('OPENAI_MODEL', 'gpt-4o-mini');
            $payload = [
                'model' => $model,
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userMessage],
                ],
                'max_tokens' => 250,
            ];
            $res = $this->httpPostJson('https://api.openai.com/v1/chat/completions', $payload, [
                'Authorization: Bearer ' . $apiKey,
            ]);
            return $res['choices'][0]['message']['content'] ?? null;
        }

        return null;
    }

    private function httpPostJson(string $url, array $payload, array $extraHeaders = []): ?array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            return null;
        }
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json'], $extraHeaders),
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $code < 200 || $code >= 300) {
            return null;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }
}
