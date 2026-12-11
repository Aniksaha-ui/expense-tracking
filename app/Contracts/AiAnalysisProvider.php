<?php

namespace App\Contracts;

interface AiAnalysisProvider
{
    /**
     * Send a prompt to the AI and return the parsed JSON output matching the given schema.
     *
     * @throws \RuntimeException on API or parse failure
     */
    public function complete(
        string $systemPrompt,
        string $userContent,
        array $jsonSchema,
        string $schemaName,
        int $maxTokens = 700,
    ): array;
}
