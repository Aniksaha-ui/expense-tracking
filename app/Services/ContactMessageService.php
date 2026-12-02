<?php

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ContactMessageService
{
    public const TABLE = 'portfolio_contact_messages';

    public const STATUSES = ['unread', 'read', 'replied', 'archived'];

    public function createMessage(array $data): object
    {
        $messageId = DB::table(self::TABLE)->insertGetId([
            'name' => trim($data['name']),
            'email' => trim($data['email']),
            'subject' => isset($data['subject']) && trim((string) $data['subject']) !== '' ? trim($data['subject']) : null,
            'message' => trim($data['message']),
            'ip_address' => $data['ip_address'] ?? null,
            'user_agent' => isset($data['user_agent']) ? mb_substr((string) $data['user_agent'], 0, 500) : null,
            'status' => 'unread',
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $this->findMessage($messageId);
    }

    public function list(int $perPage, ?string $search, ?string $status): LengthAwarePaginator
    {
        return DB::table(self::TABLE)
            ->when($status && in_array($status, self::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->when($search, function ($q, string $value) {
                $q->where(function ($s) use ($value) {
                    $s->where('name', 'like', "%{$value}%")
                        ->orWhere('email', 'like', "%{$value}%")
                        ->orWhere('subject', 'like', "%{$value}%")
                        ->orWhere('message', 'like', "%{$value}%");
                });
            })
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function getById(int $messageId): object
    {
        return $this->findMessage($messageId);
    }

    public function markRead(int $messageId): object
    {
        $message = $this->findMessage($messageId);

        if ($message->status === 'unread') {
            DB::table(self::TABLE)->where('id', $messageId)->update([
                'status' => 'read',
                'read_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $this->findMessage($messageId);
    }

    public function updateStatus(int $messageId, string $status): object
    {
        $this->findMessage($messageId);

        DB::table(self::TABLE)->where('id', $messageId)->update([
            'status' => $status,
            'read_at' => $status === 'read' ? now() : null,
            'updated_at' => now(),
        ]);

        return $this->findMessage($messageId);
    }

    public function deleteMessage(int $messageId): void
    {
        if (DB::table(self::TABLE)->where('id', $messageId)->delete() === 0) {
            throw new RuntimeException('Contact message not found.');
        }
    }

    private function findMessage(int $messageId): object
    {
        $message = DB::table(self::TABLE)->where('id', $messageId)->first();

        if (! $message) {
            throw new RuntimeException('Contact message not found.');
        }

        return $message;
    }
}
