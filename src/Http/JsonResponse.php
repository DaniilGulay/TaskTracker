<?php

declare(strict_types=1);

namespace App\Http;

use Psr\Http\Message\ResponseInterface as Response;
use Slim\Psr7\Response as SlimResponse;

final class JsonResponse
{
    public static function success(Response $response, mixed $data, int $status = 200): Response
    {
        $body = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $response->getBody()->write($body);

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }

    public static function error(string $message, int $status = 400, ?array $details = null): Response
    {
        $response = new SlimResponse($status);
        $payload = ['error' => $message];
        if ($details !== null) {
            $payload['details'] = $details;
        }

        return self::success($response, $payload, $status);
    }
}
