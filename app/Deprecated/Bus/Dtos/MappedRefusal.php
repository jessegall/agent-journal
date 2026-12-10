<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Dtos;

use App\Deprecated\Processes\Data\RecoveryCall;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use JsonSerializable;
use Spatie\LaravelData\Dto;
use Throwable;

/**
 * A failure as a caller is shown it: its refusal code, its safe message and the details that help it act, such as the
 * fields that failed validation.
 *
 * @deprecated
 */
final class MappedRefusal extends Dto implements JsonSerializable
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(
        public readonly RefusalCode $code,
        public readonly string $message,
        public readonly array $details = [],
    ) {}

    /**
     * The refusal as a caller reads it, its details always a JSON object.
     *
     * @return array{code: string, message: string, details: object}
     */
    public function jsonSerialize(): array
    {
        return [
            'code' => $this->code->value,
            'message' => $this->message,
            'details' => (object) $this->details,
        ];
    }

    public static function codedRefusalOf(CodedRefusal&Throwable $failure, RecoveryCall|null $recovery = null): self
    {
        return new self($failure->refusalCode(), $failure->getMessage(), RecoveryCall::detailsOf($recovery));
    }
}
