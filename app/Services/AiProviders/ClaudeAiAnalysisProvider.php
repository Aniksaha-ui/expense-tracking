<?php

namespace App\Services\AiProviders;

use App\Contracts\AiAnalysisProvider;
use Illuminate\Support\Facades\Http;

class ClaudeAiAnalysisProvider implements AiAnalysisProvider
{
    private const API_VERSION = '2023-06-01';

    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
    ) {}

    public function complete(
        string $systemPrompt,
        string $userContent,
        array $jsonSchema,
        string $schemaName,
        int $maxTokens = 700,
    ): array {
        if ($this->apiKey === '') {
            throw new \RuntimeException('Claude API key is not configured.');
        }

        // Use tool_use to enforce structured JSON output from Claude.
        $response = Http::withHeaders([
            'x-api-key' => $this->apiKey,
            'anthropic-version' => self::API_VERSION,
        ])
            ->acceptJson()
            ->timeout(45)
            ->post('https://api.anthropic.com/v1/messages', [
                'model' => $this->model,
                'max_tokens' => $maxTokens,
                'system' => $systemPrompt,
                'messages' => [
                    ['role' => 'user', 'content' => $userContent],
                ],
                'tools' => [
                    [
                        'name' => $schemaName,
                        'description' => 'Provide the analysis in the required structured JSON format.',
                        'input_schema' => $jsonSchema,
                    ],
                ],
                'tool_choice' => ['type' => 'tool', 'name' => $schemaName],
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Claude API returned HTTP '.$response->status().'.');
        }

        $input = $this->extractToolInput($response->json(), $schemaName);

        if ($input === null) {
            throw new \RuntimeException('Claude returned no tool use output.');
        }

        return $input;
    }

    private function extractToolInput(array $response, string $toolName): ?array
    {
        foreach ($response['content'] ?? [] as $block) {
            if (($block['type'] ?? '') === 'tool_use' && ($block['name'] ?? '') === $toolName) {
                return is_array($block['input']) ? $block['input'] : null;
            }
        }

        return null;
    }
}
