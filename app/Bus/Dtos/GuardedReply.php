<?php

declare(strict_types=1);

namespace App\Bus\Dtos;

use App\States\Engine\Enums\CommandOriginStatus;
use Spatie\LaravelData\Dto;

/**
 * What a guarded command answered: its origin's status under the command's locks and the value the command returned.
 */
final class GuardedReply extends Dto
{
    public function __construct(public readonly CommandOriginStatus $status, public readonly mixed $value) {}
}
