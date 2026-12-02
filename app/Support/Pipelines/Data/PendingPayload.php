<?php

declare(strict_types=1);

namespace App\Support\Pipelines\Data;

use App\Api\Contracts\Domains\ApiPayload;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Dto;

/**
 * One call a console command sends, and whether its answer is printed on one line.
 */
final class PendingPayload extends Dto
{
    /**
     * @param  ApiPayload<Data>  $call
     */
    public function __construct(public readonly ApiPayload $call, public readonly bool $isOneLine = false) {}
}
