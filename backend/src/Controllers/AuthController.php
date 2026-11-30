<?php
declare(strict_types=1);

namespace HalfWay2\Controllers;

use HalfWay2\Config\Database;
use HalfWay2\Security\Auth;

final class AuthController
{
    public function login(array $body): array
    {
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        $password = (string) ($body['password'] ?? '');

        if ($email === '' || $password === '') {
            return ['status' => 422, 'data' => ['error' => 'Informe e-mail e senha para entrar.']];
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT u.id, u.name, u.email, u.password_hash, u.role, u.headline, u.company_id, c.name AS company_name
             FROM users u
             LEFT JOIN companies c ON c.id = u.company_id
             WHERE LOWER(u.email) = ?'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            return ['status' => 401, 'data' => ['error' => 'E-mail ou senha invalidos. Verifique suas credenciais.']];
        }

        unset($user['password_hash']);
        $token = Auth::createToken($user);

        return [
            'status' => 200,
            'data' => [
                'token' => $token,
                'user' => $user,
            ],
        ];
    }

    public function register(array $body): array
    {
        $name = trim((string) ($body['name'] ?? ''));
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        $password = (string) ($body['password'] ?? '');
        $role = trim((string) ($body['role'] ?? 'recruiter'));
        $headline = trim((string) ($body['headline'] ?? ''));
        $companyId = !empty($body['company_id']) ? (int) $body['company_id'] : null;

        if ($name === '' || mb_strlen($name, 'UTF-8') < 2) {
            return ['status' => 422, 'data' => ['error' => 'Informe seu nome completo.']];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['status' => 422, 'data' => ['error' => 'Informe um e-mail valido.']];
        }
        if (strlen($password) < 6) {
            return ['status' => 422, 'data' => ['error' => 'A senha deve ter no minimo 6 caracteres.']];
        }
        if (!in_array($role, ['recruiter', 'candidate'], true)) {
            $role = 'recruiter';
        }

        $pdo = Database::connection();
        $exists = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ?');
        $exists->execute([$email]);
        if ($exists->fetch()) {
            return ['status' => 409, 'data' => ['error' => 'Este e-mail ja esta cadastrado no HalfWay2.']];
        }

        $ins = $pdo->prepare(
            'INSERT INTO users (name, email, password_hash, role, headline, company_id)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([
            $name,
            $email,
            password_hash($password, PASSWORD_BCRYPT),
            $role,
            $headline !== '' ? $headline : ($role === 'recruiter' ? 'Recrutador na rede HalfWay2' : 'Profissional na rede HalfWay2'),
            $companyId,
        ]);

        $id = (int) $pdo->lastInsertId();
        $stmt = $pdo->prepare(
            'SELECT u.id, u.name, u.email, u.role, u.headline, u.company_id, c.name AS company_name
             FROM users u
             LEFT JOIN companies c ON c.id = u.company_id
             WHERE u.id = ?'
        );
        $stmt->execute([$id]);
        $user = $stmt->fetch();

        return [
            'status' => 201,
            'data' => [
                'token' => Auth::createToken($user),
                'user' => $user,
            ],
        ];
    }

    public function me(?array $user): array
    {
        if (!$user) {
            return ['status' => 401, 'data' => ['error' => 'Sessao expirada ou nao autenticada.']];
        }
        return ['status' => 200, 'data' => ['user' => $user]];
    }
}
