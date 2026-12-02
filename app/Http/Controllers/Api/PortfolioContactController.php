<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\ContactMessageResource;
use App\Services\ContactMessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class PortfolioContactController extends Controller
{
    public function __construct(private readonly ContactMessageService $contactService) {}

    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = min(max($request->integer('per_page', 15), 1), 100);
            $search = trim((string) $request->query('search', ''));
            $status = $request->filled('status') ? trim((string) $request->query('status')) : null;

            return $this->successResponse(
                ContactMessageResource::collection($this->contactService->list($perPage, $search ?: null, $status))
            );
        } catch (\Throwable $e) {
            return $this->errorResponse('Unable to fetch contact messages.', status: 500);
        }
    }

    public function show(int $contactId): JsonResponse
    {
        try {
            $message = $this->contactService->getById($contactId);

            if ($message->status === 'unread') {
                $message = $this->contactService->markRead($contactId);
            }

            return $this->successResponse(new ContactMessageResource($message));
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), status: 404);
        } catch (\Throwable $e) {
            return $this->errorResponse('Unable to fetch contact message.', status: 500);
        }
    }

    public function update(Request $request, int $contactId): JsonResponse
    {
        $request->validate([
            'status' => ['required', 'string', 'in:unread,read,replied,archived'],
        ]);

        try {
            return $this->successResponse(
                new ContactMessageResource($this->contactService->updateStatus($contactId, $request->string('status'))),
                'Contact message status updated.'
            );
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), status: 404);
        } catch (\Throwable $e) {
            return $this->errorResponse('Unable to update contact message.', status: 500);
        }
    }

    public function destroy(int $contactId): JsonResponse
    {
        try {
            $this->contactService->deleteMessage($contactId);

            return $this->successResponse([], 'Contact message deleted.');
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), status: 404);
        } catch (\Throwable $e) {
            return $this->errorResponse('Unable to delete contact message.', status: 500);
        }
    }
}
