<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\JsonResponse;
use App\Repository\TaskRepository;
use App\Repository\UserRepository;
use App\Validation\TaskValidator;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class TaskController
{
    public function __construct(
        private readonly TaskRepository $tasks,
        private readonly UserRepository $users,
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        $status = $request->getQueryParams()['status'] ?? null;

        if ($status !== null && $status !== '' && !TaskValidator::isValidStatus($status)) {
            return JsonResponse::error('Invalid status filter', 422, [
                'status' => 'Must be one of: new, in_progress, done, cancelled',
            ]);
        }

        $filter = ($status === null || $status === '') ? null : $status;

        return JsonResponse::success($response, $this->tasks->findAll($filter));
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['task_id'];
        $task = $this->tasks->findById($id);

        if ($task === null) {
            return JsonResponse::error('Task not found', 404);
        }

        return JsonResponse::success($response, $task);
    }

    public function create(Request $request, Response $response): Response
    {
        $body = (array) ($request->getParsedBody() ?? []);

        if (isset($body['assignee_id']) && $body['assignee_id'] !== null && $body['assignee_id'] !== '') {
            $body['assignee_id'] = (int) $body['assignee_id'];
        } else {
            $body['assignee_id'] = null;
        }

        $errors = TaskValidator::validateCreate($body);
        if ($errors !== []) {
            return JsonResponse::error('Validation failed', 422, $errors);
        }

        if ($body['assignee_id'] !== null && !$this->users->exists($body['assignee_id'])) {
            return JsonResponse::error('Validation failed', 422, [
                'assignee_id' => 'User not found',
            ]);
        }

        $task = $this->tasks->create([
            'title' => trim($body['title']),
            'description' => isset($body['description']) ? trim((string) $body['description']) : null,
            'requester' => trim($body['requester']),
            'assignee_id' => $body['assignee_id'],
        ]);

        return JsonResponse::success($response, $task, 201);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['task_id'];
        $existing = $this->tasks->findById($id);

        if ($existing === null) {
            return JsonResponse::error('Task not found', 404);
        }

        $body = (array) ($request->getParsedBody() ?? []);
        $payload = [];

        if (array_key_exists('status', $body)) {
            $payload['status'] = $body['status'];
        }

        if (array_key_exists('assignee_id', $body)) {
            $payload['assignee_id'] = $body['assignee_id'] === null || $body['assignee_id'] === ''
                ? null
                : (int) $body['assignee_id'];
        }

        $errors = TaskValidator::validateUpdate($payload);
        if ($errors !== []) {
            return JsonResponse::error('Validation failed', 422, $errors);
        }

        if (array_key_exists('assignee_id', $payload) && $payload['assignee_id'] !== null) {
            if (!$this->users->exists($payload['assignee_id'])) {
                return JsonResponse::error('Validation failed', 422, [
                    'assignee_id' => 'User not found',
                ]);
            }
        }

        $task = $this->tasks->update($id, $payload);

        if ($task === null) {
            return JsonResponse::error('Task not found', 404);
        }

        return JsonResponse::success($response, $task);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['task_id'];

        if (!$this->tasks->delete($id)) {
            return JsonResponse::error('Task not found', 404);
        }

        return $response->withStatus(204);
    }
}
