<?php
declare(strict_types=1);

namespace HalfWay2\Chatbot;

/**
 * [Secao 1 - Gerador de Linguagem Natural (output)]
 * Converte resultados estruturados das ferramentas, estados de dialogo e
 * analises cognitivas em respostas naturais em PT-BR com cartoes interativos
 * e chips de sugestao responsiva.
 */
final class NlgEngine
{
    public function generate(array $dialogueDecision, array $orchestration, array $nlp, ?array $user): array
    {
        $userName = $user ? explode(' ', (string) $user['name'])[0] : 'visitante';
        $sentiment = $nlp['cognition']['sentiment'] ?? 'neutro';
        $urgency = $nlp['cognition']['urgency'] ?? 'normal';

        if (!empty($orchestration['llm_used']) && !empty($orchestration['llm_reply'])) {
            return [
                'text' => trim((string) $orchestration['llm_reply']),
                'cards' => [],
                'suggestions' => ['Listar vagas remotas', 'Ver servicos', 'Executar auditoria RPA'],
                'action_performed' => 'llm_response',
                'refresh_targets' => [],
            ];
        }

        if ($dialogueDecision['mode'] === 'flow_cancelled') {
            return [
                'text' => "Tudo certo, {$userName}! Cancelei o fluxo em andamento e limpei o contexto. Como posso ajudar agora?",
                'cards' => [],
                'suggestions' => ['Listar vagas abertas', 'Criar nova vaga', 'Ver servicos', 'Resumo do sistema'],
                'action_performed' => 'cancel_flow',
                'refresh_targets' => [],
            ];
        }

        if ($dialogueDecision['mode'] === 'prompt_slot') {
            return $this->promptSlot($dialogueDecision);
        }

        $task = $orchestration['task_result'];
        $intent = $dialogueDecision['intent'];

        $empathyPrefix = '';
        if ($sentiment === 'negativo') {
            $empathyPrefix = 'Entendi sua preocupacao e vou priorizar isso agora. ';
        } elseif ($urgency === 'alta') {
            $empathyPrefix = 'Prioridade alta detectada! ';
        }

        return match ($intent) {
            'greeting' => [
                'text' => "Ola, {$userName}! Sou o Assistente IA do HalfWay2. Posso filtrar vagas com transparencia salarial, cadastrar vagas (itens) e servicos direto no banco, consultar empresas verificadas ou disparar automacoes RPA.",
                'cards' => [],
                'suggestions' => ['Vagas remotas', 'Criar vaga', 'Listar servicos', 'Executar auditoria RPA', 'Resumo do sistema'],
                'action_performed' => 'greeting',
                'refresh_targets' => [],
            ],
            'help' => [
                'text' => "Comandos que executo integrados ao back-end PHP:\n• Buscar vagas filtradas (ex.: \"vagas remotas senior PHP\" ou \"vagas acima de 10000\")\n• Cadastrar vaga guiada ou direta (ex.: \"criar vaga: Engenheiro Backend Remoto 11000\")\n• Remover vaga por ID (ex.: \"excluir vaga #5\")\n• Listar ou cadastrar servicos de recrutamento/carreira\n• Disparar robos RPA (auditoria anti-spam, transparencia salarial, onboarding ou relatorio)",
                'cards' => [],
                'suggestions' => ['Vagas remotas', 'Criar vaga', 'Criar servico', 'Auditar vagas RPA'],
                'action_performed' => 'help',
                'refresh_targets' => [],
            ],
            'thanks' => [
                'text' => "Por nada, {$userName}! Se precisar filtrar mais oportunidades, cadastrar um novo servico ou rodar uma auditoria RPA, e so chamar.",
                'cards' => [],
                'suggestions' => ['Resumo do sistema', 'Listar vagas abertas', 'Ver empresas verificadas'],
                'action_performed' => 'thanks',
                'refresh_targets' => [],
            ],
            'list_items' => $this->formatListItems($task, $empathyPrefix),
            'create_item' => $this->formatCreateItem($task),
            'delete_item' => $this->formatDeleteItem($task),
            'list_services' => $this->formatListServices($task, $empathyPrefix),
            'create_service' => $this->formatCreateService($task),
            'list_companies' => $this->formatListCompanies($task),
            'stats_overview' => $this->formatStats($task),
            'run_rpa' => $this->formatRpa($task, $empathyPrefix),
            default => [
                'text' => $empathyPrefix . "Nao identifiquei um comando exato para essa frase, mas posso filtrar vagas (itens), gerenciar servicos de recrutamento, consultar empresas verificadas ou executar rotinas RPA. Escolha um atalho abaixo ou digite \"ajuda\".",
                'cards' => [],
                'suggestions' => ['Listar vagas remotas', 'Listar servicos', 'Resumo do sistema', 'Auditar vagas RPA'],
                'action_performed' => 'fallback',
                'refresh_targets' => [],
            ],
        };
    }

    private function promptSlot(array $decision): array
    {
        $flow = $decision['active_flow'];
        $slot = $decision['waiting_slot'] ?? '';

        if ($flow === 'create_item_wizard') {
            return match ($slot) {
                'title' => [
                    'text' => 'Vamos publicar uma nova vaga (item) no HalfWay2! Qual sera o titulo da vaga? (Ex.: Desenvolvedor Backend PHP Senior)',
                    'cards' => [],
                    'suggestions' => ['Desenvolvedor Backend PHP Senior', 'Analista de Dados Pleno', 'Cancelar'],
                    'action_performed' => 'slot_prompt_title',
                    'refresh_targets' => [],
                ],
                'work_model' => [
                    'text' => 'Otimo titulo! Qual sera a modalidade de trabalho dessa vaga?',
                    'cards' => [],
                    'suggestions' => ['Remoto', 'Hibrido', 'Presencial', 'Cancelar'],
                    'action_performed' => 'slot_prompt_work_model',
                    'refresh_targets' => [],
                ],
                default => [
                    'text' => 'Para manter nossa politica de transparencia salarial, qual o salario minimo mensal em R$? (Ex.: 9500)',
                    'cards' => [],
                    'suggestions' => ['6500', '9500', '13000', 'Cancelar'],
                    'action_performed' => 'slot_prompt_salary',
                    'refresh_targets' => [],
                ],
            };
        }

        return match ($slot) {
            'name' => [
                'text' => 'Vamos cadastrar um novo servico no catalogo HalfWay2! Qual e o nome do servico?',
                'cards' => [],
                'suggestions' => ['Revisao Tecnica de Curriculo', 'Impulsionamento de Vaga Tech', 'Cancelar'],
                'action_performed' => 'slot_prompt_service_name',
                'refresh_targets' => [],
            ],
            default => [
                'text' => 'Qual sera o valor do servico em R$? (Ex.: 350)',
                'cards' => [],
                'suggestions' => ['250', '490', '1200', 'Cancelar'],
                'action_performed' => 'slot_prompt_service_price',
                'refresh_targets' => [],
            ],
        };
    }

    private function formatListItems(array $task, string $prefix): array
    {
        $rows = $task['data'] ?? [];
        if (empty($rows)) {
            return [
                'text' => $prefix . 'Nao encontrei vagas com esses filtros exatos no momento. Tente ampliar a modalidade ou faixa salarial.',
                'cards' => [],
                'suggestions' => ['Listar todas as vagas', 'Criar nova vaga', 'Ver empresas verificadas'],
                'action_performed' => 'list_items',
                'refresh_targets' => [],
            ];
        }

        $cards = array_map(static function (array $r): array {
            $min = number_format((float) $r['salary_min'], 0, ',', '.');
            $max = number_format((float) $r['salary_max'], 0, ',', '.');
            return [
                'kind' => 'item',
                'id' => (int) $r['id'],
                'title' => $r['title'],
                'subtitle' => $r['company_name'] . ' • ' . $r['work_model'] . ' • ' . $r['seniority'],
                'meta' => "R$ {$min} - R$ {$max} • Qualidade {$r['quality_score']}/100",
                'badge' => (bool) $r['company_verified'] ? 'Verificada' : 'Em revisao',
            ];
        }, $rows);

        return [
            'text' => $prefix . 'Encontrei ' . count($rows) . ' vaga(s) aderente(s) no feed filtrado HalfWay2:',
            'cards' => $cards,
            'suggestions' => ['Criar nova vaga', 'Auditar vagas RPA', 'Listar servicos'],
            'action_performed' => 'list_items',
            'refresh_targets' => [],
        ];
    }

    private function formatCreateItem(array $task): array
    {
        if (empty($task['ok'])) {
            return [
                'text' => 'Nao foi possivel publicar a vaga: ' . ($task['error'] ?? 'dados incompletos.'),
                'cards' => [],
                'suggestions' => ['Criar nova vaga', 'Ajuda'],
                'action_performed' => 'create_item_error',
                'refresh_targets' => [],
            ];
        }

        $d = $task['data'];
        $min = number_format((float) $d['salary_min'], 0, ',', '.');
        $max = number_format((float) $d['salary_max'], 0, ',', '.');

        return [
            'text' => "Vaga #{$d['id']} publicada com sucesso no banco de dados! O feed de Vagas (Itens) ja foi sincronizado.",
            'cards' => [[
                'kind' => 'item',
                'id' => $d['id'],
                'title' => $d['title'],
                'subtitle' => "{$d['company_name']} • {$d['work_model']} • {$d['seniority']}",
                'meta' => "R$ {$min} - R$ {$max} • Score Cognitivo {$d['quality_score']}/100",
                'badge' => 'Publicada agora',
            ]],
            'suggestions' => ['Listar vagas abertas', 'Executar auditoria RPA', 'Resumo do sistema'],
            'action_performed' => 'create_item',
            'refresh_targets' => $task['refresh_targets'] ?? ['items', 'stats'],
        ];
    }

    private function formatDeleteItem(array $task): array
    {
        if (empty($task['ok'])) {
            return [
                'text' => $task['error'] ?? 'Nao consegui remover a vaga informada.',
                'cards' => [],
                'suggestions' => ['Listar vagas abertas', 'Ajuda'],
                'action_performed' => 'delete_item_error',
                'refresh_targets' => [],
            ];
        }
        $d = $task['data'];
        return [
            'text' => "Vaga #{$d['id']} (\"{$d['title']}\") removida permanentemente do catalogo HalfWay2.",
            'cards' => [],
            'suggestions' => ['Listar vagas abertas', 'Resumo do sistema'],
            'action_performed' => 'delete_item',
            'refresh_targets' => $task['refresh_targets'] ?? ['items', 'stats'],
        ];
    }

    private function formatListServices(array $task, string $prefix): array
    {
        $rows = $task['data'] ?? [];
        $cards = array_map(static function (array $r): array {
            $price = number_format((float) $r['price'], 2, ',', '.');
            return [
                'kind' => 'service',
                'id' => (int) $r['id'],
                'title' => $r['name'],
                'subtitle' => "{$r['provider_name']} • {$r['category']} • {$r['delivery_mode']}",
                'meta' => "R$ {$price} • SLA {$r['sla_hours']}h • {$r['duration_days']} dias",
                'badge' => ucfirst((string) $r['status']),
            ];
        }, $rows);

        return [
            'text' => $prefix . 'Aqui estao os ' . count($rows) . ' servicos de recrutamento e carreira cadastrados:',
            'cards' => $cards,
            'suggestions' => ['Criar novo servico', 'Listar vagas abertas', 'Resumo do sistema'],
            'action_performed' => 'list_services',
            'refresh_targets' => [],
        ];
    }

    private function formatCreateService(array $task): array
    {
        if (empty($task['ok'])) {
            return [
                'text' => 'Nao foi possivel cadastrar o servico: ' . ($task['error'] ?? 'dados invalidos.'),
                'cards' => [],
                'suggestions' => ['Criar novo servico', 'Listar servicos'],
                'action_performed' => 'create_service_error',
                'refresh_targets' => [],
            ];
        }
        $d = $task['data'];
        $price = number_format((float) $d['price'], 2, ',', '.');
        return [
            'text' => "Servico #{$d['id']} cadastrado com sucesso no catalogo HalfWay2!",
            'cards' => [[
                'kind' => 'service',
                'id' => $d['id'],
                'title' => $d['name'],
                'subtitle' => "{$d['provider_name']} • {$d['category']}",
                'meta' => "R$ {$price} • Online",
                'badge' => 'Ativo',
            ]],
            'suggestions' => ['Listar servicos', 'Resumo do sistema'],
            'action_performed' => 'create_service',
            'refresh_targets' => $task['refresh_targets'] ?? ['services', 'stats'],
        ];
    }

    private function formatListCompanies(array $task): array
    {
        $rows = $task['data'] ?? [];
        $cards = array_map(static fn (array $r): array => [
            'kind' => 'company',
            'id' => (int) $r['id'],
            'title' => $r['name'],
            'subtitle' => "{$r['sector']} • {$r['city']}, {$r['state']} • Porte {$r['size']}",
            'meta' => "{$r['open_jobs']} vaga(s) aberta(s)",
            'badge' => (bool) $r['verified'] ? 'Verificada' : 'Pendente',
        ], $rows);

        return [
            'text' => 'Empresas cadastradas na rede filtrada HalfWay2 (' . count($rows) . '):',
            'cards' => $cards,
            'suggestions' => ['Onboarding RPA de empresas', 'Listar vagas abertas'],
            'action_performed' => 'list_companies',
            'refresh_targets' => [],
        ];
    }

    private function formatStats(array $task): array
    {
        $d = $task['data'] ?? [];
        return [
            'text' => sprintf(
                "Resumo atual do ecossistema HalfWay2:\n• Empresas: %d cadastradas (%d verificadas)\n• Vagas (Itens): %d no total (%d abertas) — Qualidade media %s/100\n• Servicos: %d cadastrados (%d ativos)\n• Automacoes RPA executadas: %d",
                $d['companies_total'] ?? 0,
                $d['companies_verified'] ?? 0,
                $d['items_total'] ?? 0,
                $d['items_open'] ?? 0,
                $d['avg_quality_score'] ?? 0,
                $d['services_total'] ?? 0,
                $d['services_active'] ?? 0,
                $d['rpa_runs'] ?? 0
            ),
            'cards' => [],
            'suggestions' => ['Auditar vagas RPA', 'Gerar relatorio RPA', 'Listar vagas remotas'],
            'action_performed' => 'stats_overview',
            'refresh_targets' => [],
        ];
    }

    private function formatRpa(array $task, string $prefix): array
    {
        $d = $task['data'] ?? [];
        return [
            'text' => $prefix . ($d['summary'] ?? 'Automacao RPA executada com sucesso.'),
            'cards' => [[
                'kind' => 'rpa',
                'id' => $d['job_id'] ?? 0,
                'title' => $d['workflow_name'] ?? 'Rotina RPA',
                'subtitle' => 'Disparado via Chatbot • Protocolo #' . ($d['job_id'] ?? 0),
                'meta' => 'Registros processados: ' . ($d['items_processed'] ?? 0),
                'badge' => 'Concluido',
            ]],
            'suggestions' => ['Gerar relatorio RPA', 'Onboarding RPA de empresas', 'Resumo do sistema'],
            'action_performed' => 'run_rpa',
            'refresh_targets' => $task['refresh_targets'] ?? ['rpa', 'stats'],
        ];
    }
}
