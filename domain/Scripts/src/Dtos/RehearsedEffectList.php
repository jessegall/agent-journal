<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

use Domain\Scripts\Data\ScriptTestReceipt;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class RehearsedEffectList extends Dto
{
    /**
     * @param  list<string>  $commands
     * @param  list<string>  $refused
     * @param  list<ScriptTestReceipt>  $receipts
     */
    public function __construct(
        public readonly array $commands,
        public readonly array $refused,
        public readonly array $receipts,
        public readonly string|null $guidance = null,
    ) {}
}
