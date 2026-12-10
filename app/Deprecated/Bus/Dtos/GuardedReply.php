<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Dtos;

use App\Deprecated\States\Engine\Enums\CommandOriginStatus;
use PhpOption\Option;
use Spatie\LaravelData\Dto;

/**
 * What a guarded command answered: its origin's status under the command's locks and the value the command returned.
 *
 * @deprecated
 */
final class GuardedReply extends Dto
{
    /**
     * @param  Option<mixed>  $value  the command's result, None when it returns nothing or did not run
     */
    public function __construct(public readonly CommandOriginStatus $status, public readonly Option $value) {}
}
