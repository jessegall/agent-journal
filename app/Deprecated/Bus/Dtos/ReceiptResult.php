<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Dtos;

use App\Deprecated\Shell\Enums\ReceiptStatus;
use Spatie\LaravelData\Dto;

/** The caller’s receipt status, typed reply and refusal under one request key. 
 * @deprecated
 */
final class ReceiptResult extends Dto
{
    public function __construct(
        public readonly ReceiptStatus $status,
        public readonly mixed $result,
        public readonly string $refusalCode,
        public readonly string $refusalMessage,
        public readonly bool $isExpired,
    ) {}
}
