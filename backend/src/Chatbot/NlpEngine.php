<?php
declare(strict_types=1);

namespace HalfWay2\Chatbot;

/**
 * [Secao 1 - Processamento de Linguagem Natural (PLN)]
 * Normalizacao linguistica PT-BR, tokenizacao, classificacao de intencoes
 * baseada em pesos lexicais/frasais e extracao de entidades nomeadas.
 */
final class NlpEngine
{
    private const INTENT_RULES = [
        'greeting' => [
            'patterns' => ['ola', 'oi', 'bom dia', 'boa tarde', 'boa noite', 'e ai', 'hey', 'hello', 'tudo bem'],
            'weight' => 1.0,
        ],
        'help' => [
            'patterns' => ['ajuda', 'help', 'o que voce faz', 'comandos', 'como usar', 'menu', 'opcoes', 'capacidades'],
            'weight' => 1.05,
        ],
        'run_rpa' => [
            'patterns' => [
                'rpa', 'automacao', 'auditar vagas', 'auditoria', 'anti-spam', 'antispam',
                'relatorio', 'exportar', 'robo', 'executar rotina', 'padronizar salarios', 'boas-vindas',
            ],
            'weight' => 1.35,
        ],
        'create_item' => [
            'patterns' => [
                'criar vaga', 'nova vaga', 'cadastrar vaga', 'publicar vaga', 'divulgar vaga',
                'criar item', 'novo item', 'cadastrar item', 'adicionar vaga',
            ],
            'weight' => 1.35,
        ],
        'delete_item' => [
            'patterns' => [
                'excluir vaga', 'deletar vaga', 'remover vaga', 'apagar vaga',
                'excluir item', 'deletar item', 'remover item',
            ],
            'weight' => 1.35,
        ],
        'list_items' => [
            'patterns' => [
                'listar vagas', 'ver vagas', 'buscar vagas', 'mostrar vagas', 'vagas abertas',
                'vagas remotas', 'vagas', 'oportunidades', 'listar itens', 'ver itens', 'procurar vaga',
            ],
            'weight' => 1.15,
        ],
        'create_service' => [
            'patterns' => [
                'criar servico', 'novo servico', 'cadastrar servico', 'adicionar servico', 'oferecer servico',
            ],
            'weight' => 1.35,
        ],
        'list_services' => [
            'patterns' => [
                'listar servicos', 'ver servicos', 'mostrar servicos', 'servicos', 'mentoria',
                'triagem', 'impulsionamento', 'headhunting', 'catalogo de servicos',
            ],
            'weight' => 1.15,
        ],
        'list_companies' => [
            'patterns' => [
                'listar empresas', 'ver empresas', 'empresas verificadas', 'empresas cadastradas', 'empresas',
            ],
            'weight' => 1.15,
        ],
        'create_company' => [
            'patterns' => [
                'cadastrar empresa', 'criar empresa', 'nova empresa', 'registrar empresa',
            ],
            'weight' => 1.35,
        ],
        'stats_overview' => [
            'patterns' => [
                'estatisticas', 'resumo', 'metricas', 'quantas vagas', 'quantos servicos',
                'quantas empresas', 'status do sistema', 'painel', 'indicadores',
            ],
            'weight' => 1.25,
        ],
        'cancel_flow' => [
            'patterns' => ['cancelar', 'parar', 'sair', 'desistir', 'reiniciar', 'reset'],
            'weight' => 1.4,
        ],
        'thanks' => [
            'patterns' => ['obrigado', 'obrigada', 'valeu', 'agradeco', 'perfeito obrigado'],
            'weight' => 1.0,
        ],
    ];

    public function normalize(string $text): string
    {
        $lower = mb_strtolower($text, 'UTF-8');
        $map = [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', 'ñ' => 'n',
        ];
        return strtr($lower, $map);
    }

    public function analyze(string $rawText, CognitiveServices $cognitive): array
    {
        $normalized = $this->normalize($rawText);
        $tokens = preg_split('/[^a-z0-9]+/i', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $scores = [];
        foreach (self::INTENT_RULES as $intent => $rule) {
            $score = 0.0;
            foreach ($rule['patterns'] as $pattern) {
                if (str_contains($normalized, $pattern)) {
                    $phraseBonus = str_contains($pattern, ' ') ? 0.55 : 0.35;
                    $score += $phraseBonus * $rule['weight'];
                }
            }
            if ($score > 0) {
                $scores[$intent] = round(min(0.99, 0.45 + $score), 4);
            }
        }

        arsort($scores);
        $topIntent = 'fallback';
        $confidence = 0.35;
        if (!empty($scores)) {
            $topIntent = (string) array_key_first($scores);
            $confidence = (float) current($scores);
        }

        $entities = $this->extractEntities($rawText, $normalized);
        $cognition = $cognitive->analyzeMessage($normalized);
        if (!empty($cognition['detected_skills'])) {
            $entities['skills'] = $cognition['detected_skills'];
        }

        return [
            'normalized_text' => $normalized,
            'tokens' => $tokens,
            'token_count' => count($tokens),
            'intent' => $topIntent,
            'confidence' => $confidence,
            'candidate_intents' => array_slice($scores, 0, 3, true),
            'entities' => $entities,
            'cognition' => $cognition,
        ];
    }

    private function extractEntities(string $rawText, string $normalized): array
    {
        $entities = [];

        // Modalidade de trabalho
        if (str_contains($normalized, 'remoto') || str_contains($normalized, 'remota') || str_contains($normalized, 'home office')) {
            $entities['work_model'] = 'Remoto';
        } elseif (str_contains($normalized, 'hibrid')) {
            $entities['work_model'] = 'Hibrido';
        } elseif (str_contains($normalized, 'presencial')) {
            $entities['work_model'] = 'Presencial';
        }

        // Senioridade
        foreach (['estagio' => 'Estagio', 'junior' => 'Junior', 'pleno' => 'Pleno', 'senior' => 'Senior', 'especialista' => 'Especialista'] as $k => $v) {
            if (preg_match('/\b' . $k . '\b/', $normalized)) {
                $entities['seniority'] = $v;
                break;
            }
        }

        // Categoria
        $categories = [
            'engenharia' => 'Engenharia',
            'dev' => 'Engenharia',
            'desenvolvedor' => 'Engenharia',
            'qa' => 'Engenharia',
            'design' => 'Design',
            'dados' => 'Dados',
            'produto' => 'Produto',
            'comercial' => 'Comercial',
            'operacoes' => 'Operacoes',
            'divulgacao' => 'Divulgacao',
            'triagem' => 'Triagem',
            'carreira' => 'Carreira',
            'verificacao' => 'Verificacao',
            'headhunting' => 'Headhunting',
        ];
        foreach ($categories as $k => $v) {
            if (preg_match('/\b' . $k . '\b/', $normalized)) {
                $entities['category'] = $v;
                break;
            }
        }

        // Salario ou preco numerico (ex: R$ 8000, 10k, acima de 9000)
        if (preg_match('/(?:r\$\s*)?(\d{1,3}(?:\.\d{3})+|\d{3,6})(?:,\d{2})?/i', $normalized, $m)) {
            $num = (float) str_replace('.', '', $m[1]);
            if ($num >= 50) {
                $entities['amount'] = $num;
            }
        } elseif (preg_match('/\b(\d{1,2})k\b/i', $normalized, $m)) {
            $entities['amount'] = (float) $m[1] * 1000;
        }

        // ID explicito (ex: vaga #3, item 5, id 2)
        if (preg_match('/(?:#|id\s*|vaga\s*|item\s*|servico\s*)(\d+)\b/i', $normalized, $m)) {
            $entities['target_id'] = (int) $m[1];
        }

        // Filtro de empresa verificada
        if (str_contains($normalized, 'verificad')) {
            $entities['verified_only'] = true;
        }

        // Titulo/nome entre aspas ou apos ":"
        if (preg_match('/"([^"]{3,120})"/u', $rawText, $m)) {
            $entities['quoted_title'] = trim($m[1]);
        } elseif (preg_match('/:\s*([^,;]{3,100})/u', $rawText, $m)) {
            $entities['quoted_title'] = trim($m[1]);
        }

        // Tipo de RPA
        if (str_contains($normalized, 'auditoria') || str_contains($normalized, 'auditar') || str_contains($normalized, 'anti-spam') || str_contains($normalized, 'antispam')) {
            $entities['rpa_workflow'] = 'audit_jobs';
        } elseif (str_contains($normalized, 'relatorio') || str_contains($normalized, 'exportar')) {
            $entities['rpa_workflow'] = 'export_report';
        } elseif (str_contains($normalized, 'salario') || str_contains($normalized, 'padronizar')) {
            $entities['rpa_workflow'] = 'salary_transparency';
        } elseif (str_contains($normalized, 'boas-vindas') || str_contains($normalized, 'onboarding')) {
            $entities['rpa_workflow'] = 'onboarding_pack';
        }

        return $entities;
    }
}
