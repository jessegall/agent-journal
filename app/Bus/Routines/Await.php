<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use Closure;
use Spatie\LaravelData\Data;

final readonly class Await
{
    /** 
     * @param Closure(): bool $ready
     */
    public function __construct(public string $condition, public Data $subject, public Closure $ready) {}
}
