<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Support;

use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Exceptions\ResultTooLarge;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;

/**
 * The byte budget of a tool result: 16 KiB for the whole result as sent, its structured content and the text that
 * mirrors it, of which 2 KiB stay free for status and recovery.
 *
 * @deprecated
 */
final readonly class ResultBudget
{
    public const int RESULT_BYTES = 16384;

    public const int RECOVERY_BYTES = 2048;

    private const int JSON_FLAGS = JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

    /**
     * Whether a payload, counted with the text that mirrors it, leaves the 2 KiB kept for status and recovery.
     *
     * @param  array<string, mixed>  $responseFields
     */
    public function doesPayloadFit(array $responseFields): bool
    {
        return self::payloadBytes($responseFields) <= self::RESULT_BYTES - self::RECOVERY_BYTES;
    }

    /**
     * The result as a structured response, refused when it is over budget.
     *
     * @throws ResultTooLarge
     */
    public function fit(ToolResult $toolResult): ResponseFactory
    {
        if (! $this->doesPayloadFit($toolResult->responseFields)) {
            $bytes = self::payloadBytes($toolResult->responseFields);

            throw ResultTooLarge::for('payload', $bytes, self::RESULT_BYTES - self::RECOVERY_BYTES);
        }

        $structured = $toolResult->structuredContent();
        $resultBytes = self::resultBytes($structured);

        if ($resultBytes > self::RESULT_BYTES) {
            throw ResultTooLarge::for('whole', $resultBytes, self::RESULT_BYTES);
        }

        return Response::structured($structured);
    }

    /**
     * @param  array<string, mixed>  $responseFields
     */
    private static function payloadBytes(array $responseFields): int
    {
        return 2 * strlen(json_encode($responseFields, self::JSON_FLAGS));
    }

    /** @param array<string, mixed> $structured */
    private static function resultBytes(array $structured): int
    {
        $text = json_encode($structured, self::JSON_FLAGS);

        $result = json_encode(
            [
                'content' => [['type' => 'text', 'text' => $text]],
                'isError' => false,
                'structuredContent' => $structured,
            ],
            self::JSON_FLAGS,
        );

        return strlen($result);
    }
}
