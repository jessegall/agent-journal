<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\WireArrays;

use App\Deprecated\Mcp\Data\ToolResult;
use Illuminate\Http\JsonResponse;
use Spatie\LaravelData\Data;

/**
 * A response and a tool result each turned into an array by hand, beside the same two handed their Data.
 */
final class HandsArraysToTheWire
{
    public function response(Data $reply): JsonResponse
    {
        return new JsonResponse($reply->toArray());
    }

    public function result(Data $reply): ToolResult
    {
        return ToolResult::succeeded($reply->toArray());
    }

    public function handedResponse(Data $reply): JsonResponse
    {
        return new JsonResponse($reply);
    }

    public function handedResult(Data $reply): ToolResult
    {
        return ToolResult::succeeded($reply);
    }
}
