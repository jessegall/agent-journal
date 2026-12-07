<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Contracts\WaitRequest;
use Closure;
use Spatie\LaravelData\Data;

final readonly class Await implements WaitRequest
{
    /**
     * @param  Closure(): bool  $ready
     */
    public function __construct(public string $condition, public Data $subject, public Closure $ready) {}

    public function plan(WaitContext $context): WaitDefinition
    {
        $input = $context->subject($this);

        return $context->describe('await', $input, null, $this);
    }
}
