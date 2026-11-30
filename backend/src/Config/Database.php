<?php
declare(strict_types=1);

namespace HalfWay2\Config;

use PDO;
use RuntimeException;

/**
 * Fabrica PDO multi-driver (SQLite por padrao, MySQL/MariaDB opcional)
 * com auto-migracao e seed inicial de dados demonstrativos do HalfWay2.
 */
final class Database
{
    private static ?PDO $instance = null;

    public static function connection(): PDO
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $driver = strtolower(Env::get('DB_DRIVER', 'sqlite'));

        if ($driver === 'mysql') {
            $host = Env::get('DB_HOST', '127.0.0.1');
            $port = Env::get('DB_PORT', '3306');
            $name = Env::get('DB_NAME', 'halfway2');
            $user = Env::get('DB_USER', 'root');
            $pass = Env::get('DB_PASS', '');

            $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            self::$instance = $pdo;
            self::seedIfEmpty($pdo);
            return $pdo;
        }

        $rootDir = dirname(__DIR__, 2);
        $isVercel = getenv('VERCEL') !== false || isset($_ENV['VERCEL']);
        $defaultSqlite = $isVercel ? '/tmp/halfway2.sqlite' : '../database/halfway2.sqlite';
        $relPath = Env::get('DB_SQLITE_PATH', $defaultSqlite);
        $dbPath = str_starts_with($relPath, '/') ? $relPath : $rootDir . '/' . $relPath;
        $dir = dirname($dbPath);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            $dbPath = sys_get_temp_dir() . '/halfway2.sqlite';
            $dir = dirname($dbPath);
        } elseif (!is_writable($dir)) {
            $dbPath = sys_get_temp_dir() . '/halfway2.sqlite';
        }

        $pdo = new PDO('sqlite:' . $dbPath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON;');
        $pdo->exec('PRAGMA busy_timeout = 5000;');

        $schemaFile = dirname(__DIR__, 3) . '/database/schema_sqlite.sql';
        if (is_file($schemaFile)) {
            $sql = file_get_contents($schemaFile);
            if ($sql !== false) {
                $pdo->exec($sql);
            }
        }

        self::$instance = $pdo;
        self::seedIfEmpty($pdo);
        return $pdo;
    }

    public static function driver(): string
    {
        return strtolower(Env::get('DB_DRIVER', 'sqlite'));
    }

    private static function seedIfEmpty(PDO $pdo): void
    {
        $userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($userCount > 0) {
            return;
        }

        $pdo->beginTransaction();
        try {
            // 1. Empresas verificadas demonstrativas
            $companies = [
                [
                    'NorteCloud Engenharia',
                    '28.451.902/0001-14',
                    'Tecnologia & Cloud',
                    'Media',
                    'Sao Paulo',
                    'SP',
                    'https://nortecloud.example.com.br',
                    'Consultoria de arquitetura em nuvem, observabilidade e sistemas distribuidos com transparencia salarial total.',
                    1,
                ],
                [
                    'Vereda FinTech',
                    '34.918.204/0001-88',
                    'Servicos Financeiros',
                    'Grande',
                    'Curitiba',
                    'PR',
                    'https://veredafintech.example.com.br',
                    'Infraestrutura de pagamentos instantaneos e credito corporativo com times multidisciplinares 100% remotos.',
                    1,
                ],
                [
                    'Lume BioSaude',
                    '41.209.615/0001-03',
                    'HealthTech',
                    'Startup',
                    'Belo Horizonte',
                    'MG',
                    'https://lumebiosaude.example.com.br',
                    'Plataforma de telemedicina preventiva e prontuario inteligente focado em experiencia clinica.',
                    1,
                ],
                [
                    'Atlas Logistica Digital',
                    '19.874.330/0001-52',
                    'Logistica & Supply Chain',
                    'Grande',
                    'Campinas',
                    'SP',
                    'https://atlaslog.example.com.br',
                    'Operacao logistica orientada a dados e roteirizacao inteligente em toda a America Latina.',
                    0,
                ],
            ];

            $compStmt = $pdo->prepare(
                'INSERT INTO companies (name, cnpj, sector, size, city, state, website, description, verified)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $companyIds = [];
            foreach ($companies as $c) {
                $compStmt->execute($c);
                $companyIds[] = (int) $pdo->lastInsertId();
            }

            // 2. Usuarios demonstrativos
            $userStmt = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash, role, headline, company_id)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $userStmt->execute([
                'Marina Azevedo',
                'admin@halfway2.com.br',
                password_hash('HalfWay@2026', PASSWORD_BCRYPT),
                'admin',
                'Head de Talent Acquisition | Curadoria HalfWay2',
                $companyIds[0],
            ]);
            $adminId = (int) $pdo->lastInsertId();

            $userStmt->execute([
                'Lucas Ferreira',
                'rh@nortecloud.com.br',
                password_hash('Empresa@2026', PASSWORD_BCRYPT),
                'recruiter',
                'Tech Recruiter na NorteCloud Engenharia',
                $companyIds[0],
            ]);

            $userStmt->execute([
                'Camila Rocha',
                'candidato@halfway2.com.br',
                password_hash('Carreira@2026', PASSWORD_BCRYPT),
                'candidate',
                'Desenvolvedora Full-Stack PHP & React',
                null,
            ]);

            // 3. CRUD (Itens): Vagas de Emprego filtradas e transparentes
            $items = [
                [
                    $companyIds[0],
                    'Desenvolvedor(a) Full-Stack PHP & React',
                    'Engenharia',
                    'Remoto',
                    'Pleno',
                    'CLT',
                    9500,
                    13500,
                    'Brasil (100% Remoto)',
                    'PHP 8, React, JavaScript, SQL, REST APIs, Docker',
                    'Atuacao no desenvolvimento de APIs de alta disponibilidade em PHP 8 e interfaces modernas em React com foco em performance e testes automatizados.',
                    'aberta',
                    96,
                    $adminId,
                ],
                [
                    $companyIds[1],
                    'Engenheiro(a) de QA & Automacao Selenium',
                    'Engenharia',
                    'Hibrido',
                    'Pleno',
                    'CLT',
                    8200,
                    11200,
                    'Curitiba, PR',
                    'Selenium, Python, Cypress, CI/CD, API Testing',
                    'Responsavel pela estrategia de qualidade ponta a ponta, manutencao de suites Selenium e integracao continua de pipelines de regressao.',
                    'aberta',
                    94,
                    $adminId,
                ],
                [
                    $companyIds[2],
                    'Product Designer Senior (Design Systems)',
                    'Design',
                    'Remoto',
                    'Senior',
                    'CLT',
                    12500,
                    16000,
                    'Brasil (100% Remoto)',
                    'Figma, Design Systems, Acessibilidade, Pesquisa UX, Prototipacao',
                    'Lideranca da evolucao do sistema de design clinico, colaborando diretamente com engenharia frontend e equipe medica.',
                    'aberta',
                    95,
                    $adminId,
                ],
                [
                    $companyIds[1],
                    'Cientista de Dados & PLN Aplicado',
                    'Dados',
                    'Remoto',
                    'Senior',
                    'PJ',
                    14000,
                    18500,
                    'Brasil (100% Remoto)',
                    'Python, NLP, Machine Learning, SQL, LLMs',
                    'Construcao de modelos de classificacao semantica, deteccao de fraude e agentes conversacionais para atendimento corporativo.',
                    'aberta',
                    98,
                    $adminId,
                ],
                [
                    $companyIds[3],
                    'Analista de Operacoes Logisticas Junior',
                    'Operacoes',
                    'Presencial',
                    'Junior',
                    'CLT',
                    4200,
                    5600,
                    'Campinas, SP',
                    'Excel Avancado, Power BI, SQL, Roteirizacao',
                    'Monitoramento de indicadores de entrega, analise de gargalos operacionais e apoio a integracao de transportadoras.',
                    'pausada',
                    78,
                    $adminId,
                ],
            ];

            $itemStmt = $pdo->prepare(
                'INSERT INTO items
                (company_id, title, category, work_model, seniority, contract_type, salary_min, salary_max, location, skills, description, status, quality_score, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($items as $it) {
                $itemStmt->execute($it);
            }

            // 4. CRUD (Servicos): Servicos de Recrutamento, Verificacao e Carreira
            $services = [
                [
                    $companyIds[0],
                    'Impulsionamento Filtrado de Vaga (Topo Qualificado)',
                    'Divulgacao',
                    'HalfWay2 Corporate',
                    'Online',
                    490.00,
                    15,
                    4,
                    'Exibe a vaga no topo do feed filtrado apenas para candidatos aderentes as skills tecnicas e faixa salarial publicada.',
                    'ativo',
                    $adminId,
                ],
                [
                    $companyIds[0],
                    'Selo Empresa Verificada + Auditoria Anti-Spam',
                    'Verificacao',
                    'HalfWay2 Trust & Safety',
                    'Online',
                    290.00,
                    365,
                    24,
                    'Validacao documental de CNPJ, politica de transparencia salarial e ativacao do selo de empresa verificada no feed.',
                    'ativo',
                    $adminId,
                ],
                [
                    $companyIds[1],
                    'Triagem Tecnica Assistida por IA & Desafio Pratico',
                    'Triagem',
                    'NorteCloud Talent Lab',
                    'Online',
                    1250.00,
                    10,
                    48,
                    'Avaliacao tecnica estruturada de candidatos com parecer detalhado de codigo, arquitetura e fit cultural.',
                    'ativo',
                    $adminId,
                ],
                [
                    null,
                    'Mentoria de Carreira & Revisao de Portfolio Tech',
                    'Carreira',
                    'Rede de Mentores HalfWay2',
                    'Online',
                    180.00,
                    3,
                    12,
                    'Sessao individual de 60 minutos com especialista de mercado para otimizacao de curriculo, GitHub e simulacao de entrevista.',
                    'ativo',
                    $adminId,
                ],
                [
                    $companyIds[2],
                    'Headhunting Especializado para Lideranca de Produto',
                    'Headhunting',
                    'HalfWay2 Executive Search',
                    'Hibrido',
                    3800.00,
                    30,
                    24,
                    'Mapeamento ativo de profissionais seniores e liderancas de engenharia e produto com garantia de reposicao de 90 dias.',
                    'pausado',
                    $adminId,
                ],
            ];

            $servStmt = $pdo->prepare(
                'INSERT INTO services
                (company_id, name, category, provider_name, delivery_mode, price, duration_days, sla_hours, description, status, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($services as $s) {
                $servStmt->execute($s);
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
