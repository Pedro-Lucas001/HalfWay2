<?php
declare(strict_types=1);

namespace HalfWay2\Chatbot;

/**
 * [Secao 3 - Servicos Cognitivos]
 * Fornece analise de sentimento, deteccao de urgencia, extracao de skills
 * tecnicas e avaliacao cognitiva anti-spam (quality_score) para vagas.
 */
final class CognitiveServices
{
    private const POSITIVE_WORDS = [
        'obrigado', 'obrigada', 'valeu', 'otimo', 'excelente', 'perfeito',
        'adorei', 'legal', 'show', 'bom', 'parabens', 'top', 'ajuda muito',
    ];

    private const NEGATIVE_WORDS = [
        'erro', 'bug', 'problema', 'ruim', 'nao funciona', 'falha', 'lento',
        'chato', 'horrivel', 'spam', 'falsa', 'reclamacao', 'triste', 'frustrado',
    ];

    private const URGENCY_WORDS = [
        'urgente', 'agora', 'imediato', 'rapido', 'hoje', 'pra ja', 'asap',
    ];

    private const TECH_SKILLS = [
        'php', 'react', 'javascript', 'typescript', 'html', 'css', 'python',
        'selenium', 'sql', 'mysql', 'sqlite', 'docker', 'aws', 'figma',
        'node', 'java', 'git', 'ci/cd', 'nlp', 'pln', 'power bi', 'excel',
        'laravel', 'rest', 'api', 'ux', 'qa',
    ];

    public function analyzeMessage(string $normalizedText): array
    {
        $posHits = 0;
        $negHits = 0;
        foreach (self::POSITIVE_WORDS as $w) {
            if (str_contains($normalizedText, $w)) {
                $posHits++;
            }
        }
        foreach (self::NEGATIVE_WORDS as $w) {
            if (str_contains($normalizedText, $w)) {
                $negHits++;
            }
        }

        $sentiment = 'neutro';
        $sentimentScore = 0.0;
        if ($posHits > $negHits) {
            $sentiment = 'positivo';
            $sentimentScore = min(1.0, 0.4 + ($posHits * 0.2));
        } elseif ($negHits > $posHits) {
            $sentiment = 'negativo';
            $sentimentScore = max(-1.0, -0.4 - ($negHits * 0.2));
        }

        $urgency = 'normal';
        foreach (self::URGENCY_WORDS as $u) {
            if (str_contains($normalizedText, $u)) {
                $urgency = 'alta';
                break;
            }
        }

        $detectedSkills = [];
        foreach (self::TECH_SKILLS as $skill) {
            if (preg_match('/\b' . preg_quote($skill, '/') . '\b/i', $normalizedText)) {
                $detectedSkills[] = strtoupper($skill) === $skill ? $skill : ucfirst($skill);
            }
        }

        return [
            'sentiment' => $sentiment,
            'sentiment_score' => round($sentimentScore, 2),
            'urgency' => $urgency,
            'detected_skills' => array_values(array_unique($detectedSkills)),
            'language' => 'pt-BR',
        ];
    }

    /**
     * Avalia a transparencia e qualidade de uma vaga (filtro anti-spam HalfWay2).
     */
    public function scoreJobQuality(array $job, bool $companyVerified = true): array
    {
        $score = 40;
        $notes = [];

        if ($companyVerified) {
            $score += 20;
        } else {
            $notes[] = 'Empresa ainda nao verificada';
        }

        $salaryMin = (float) ($job['salary_min'] ?? 0);
        $salaryMax = (float) ($job['salary_max'] ?? 0);
        if ($salaryMin > 0 && $salaryMax >= $salaryMin) {
            $score += 20;
        } else {
            $notes[] = 'Faixa salarial ausente ou inconsistente';
        }

        if (mb_strlen(trim((string) ($job['description'] ?? '')), 'UTF-8') >= 50) {
            $score += 10;
        } else {
            $notes[] = 'Descricao muito curta (< 50 caracteres)';
        }

        if (trim((string) ($job['skills'] ?? '')) !== '') {
            $score += 10;
        } else {
            $notes[] = 'Skills tecnicas nao informadas';
        }

        return [
            'score' => min(100, max(0, $score)),
            'transparent' => $salaryMin > 0 && $companyVerified,
            'notes' => $notes,
        ];
    }
}
