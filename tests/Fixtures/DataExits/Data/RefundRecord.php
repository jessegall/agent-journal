<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Data;

use Spatie\LaravelData\Dto;
use Tests\Fixtures\DataExits\Models\Refund;

/**
 * What its model's asResource() gives, though nothing sends it: still a Resource.
 */
final class RefundRecord extends Dto
{
    public function __construct(public readonly string $number) {}

    public static function fromRefund(Refund $refund): self
    {
        return new self('1');
    }
}
