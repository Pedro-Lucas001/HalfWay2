<?php
declare(strict_types=1);

namespace HalfWay2\Security;

use HalfWay2\Config\Database;
use HalfWay2\Config\Env;

/**
 * Autenticacao stateless via token assinado HMAC-SHA256 (padrao JWT compacto)
 * e verificacao segura de senha com bcrypt.
 */
final class Auth
{
    public static function createToken(array $user): string
    {
        $header = self::base64UrlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = self::base64UrlEncode(json_encode([
            'sub' => (int) $user['id'],
            'email' => $user['email'],
            'role' => $user['role'],
            'iat' => time(),
            'exp' => time() + (60 * 60 * 24 * 7), // 7 dias
        ]));
        $signature = self::base64UrlEncode(
            hash_hmac('sha256', "{$header}.{$payload}", self::secret(), true)
        );
        return "{$header}.{$payload}.{$signature}";
    }

    public static function verifyToken(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }
        [$header, $payload, $sig] = $parts;
        $expected = self::base64UrlEncode(
            hash_hmac('sha256', "{$header}.{$payload}", self::secret(), true)
        );
        if (!hash_equals($expected, $sig)) {
            return null;
        }

        $decoded = json_decode(self::base64UrlDecode($payload), true);
        if (!is_array($decoded) || !isset($decoded['sub'], $decoded['exp'])) {
            return null;
        }
        if ((int) $decoded['exp'] < time()) {
            return null;
        }
        return $decoded;
    }

    public static function currentUser(): ?array
    {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? '';

        if ($authHeader === '' && function_exists('getallheaders')) {
            $headers = getallheaders();
            foreach ($headers as $k => $v) {
                if (strtolower($k) === 'authorization') {
                    $authHeader = $v;
                    break;
                }
            }
        }

        if (!preg_match('/Bearer\s+(.+)/i', $authHeader, $matches)) {
            return null;
        }

        $claims = self::verifyToken(trim($matches[1]));
        if ($claims === null) {
            return null;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT u.id, u.name, u.email, u.role, u.headline, u.company_id, c.name AS company_name, u.created_at
             FROM users u
             LEFT JOIN companies c ON c.id = u.company_id
             WHERE u.id = ?'
        );
        $stmt->execute([(int) $claims['sub']]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    private static function secret(): string
    {
        return Env::get('APP_SECRET', 'halfway2_integrador_2026_secret_key_change_in_prod');
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return (string) base64_decode(strtr($data, '-_', '+/'));
    }
}
