<?php

namespace App\Services\AiProviders;

use App\Contracts\AiAnalysisProvider;
use Illuminate\Support\Facades\Http;

class OpenAiAnalysisProvider implements AiAnalysisProvider
{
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
            throw new \RuntimeException('OpenAI API key is not configured.');
        }

        $response = Http::withToken($this->apiKey)
            ->acceptJson()
            ->timeout(45)
            ->post('https://api.openai.com/v1/responses', [
                'model' => $this->model,
                'instructions' => $systemPrompt,
                'input' => $userContent,
                'text' => [
                    'format' => [
                        'type' => 'json_schema',
                        'name' => $schemaName,
                        'strict' => true,
                        'schema' => $jsonSchema,
                    ],
                ],
                'max_output_tokens' => $maxTokens,
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('OpenAI returned HTTP '.$response->status().'.');
        }

        $text = $this->extractText($response->json());

        if ($text === '') {
            throw new \RuntimeException('OpenAI returned no output text.');
        }

        return json_decode($text, true, flags: JSON_THROW_ON_ERROR);
    }

    private function extractText(array $response): string
    {
        if (is_string($response['output_text'] ?? null)) {
            return trim($response['output_text']);
        }

        foreach ($response['output'] ?? [] as $output) {
            foreach ($output['content'] ?? [] as $content) {
                if (is_string($content['text'] ?? null)) {
                    return trim($content['text']);
                }
            }
        }

        return '';
    }
}
