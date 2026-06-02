<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\JsonResponse;
use App\Repository\UserRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class UserController
{
    public function __construct(private readonly UserRepository $users)
    {
    }

    public function index(Request $request, Response $response): Response
    {
        return JsonResponse::success($response, $this->users->findAll());
    }
}
