<?php

declare(strict_types=1);

namespace App\Bus\Data;

use App\CommandRules\Enums\ReceiptStatus;
use Spatie\LaravelData\Dto;

/**
 * What the caller's receipt of one command under one request key says: its state, the result a completed command
 * answered (a scalar as text, an object as its plain fields), the code and message a refused one gave, and whether it
 * no longer answers.
 */
final class ReceiptAnswer extends Dto
{
    /**
     * @param  array<string, mixed>  $fields
     */
    public function __construct(
        public readonly ReceiptStatus $status,
        public readonly string $result,
        public readonly array $fields,
        public readonly string $refusalCode,
        public readonly string $refusalMessage,
        public readonly bool $isExpired,
    ) {}
}
