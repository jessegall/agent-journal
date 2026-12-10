<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Dtos;

use App\Deprecated\Data\Attributes\Rules\ExternalId;
use JsonException;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Exceptions\CannotCreateData;
use TypeError;
use App\Deprecated\Mcp\Dtos\JsonRpcId;

/**
 * The id of a message the relay refuses whole, read only to address the refusal; a message with no id, or a null
 * one, is no JsonRpcId.
 *
 * @deprecated
 */
final class JsonRpcId extends Dto
{
    public function __construct(
        #[ExternalId('the JSON-RPC client')]
        public readonly int|string $id,
    ) {}

    /**
     * The id a JSON-RPC message names, or none when it is not JSON or names no id.
     */
    public static function idIn(string $json): int|string|null
    {
        try {
            return JsonRpcId::from(json_decode($json, true, 512, JSON_THROW_ON_ERROR))->id;
        } catch (JsonException|CannotCreateData|TypeError $invalidMessage) {
            return null;
        }
    }
}
