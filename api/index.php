<?php
declare(strict_types=1);

/**
 * Entrypoint Vercel Serverless Function (vercel-php).
 * Encaminha todas as requisicoes /api/* para o Front Controller PHP em backend/public/index.php.
 */
require_once __DIR__ . '/../backend/public/index.php';
