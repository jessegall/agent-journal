<?php

declare(strict_types=1);

namespace App\Http\Components\Tabs;

use App\Access\Contracts\VisibilityCheck;
use App\Http\Components\Component\Component;
use Closure;

final readonly class PublicationTab
{
    /**
     * @param  Closure(): Component  $read
     * @param  list<class-string<VisibilityCheck>>  $checks
     */
    public function __construct(
        public string $key,
        public string $label,
        public Closure $read,
        public array $checks = [],
    ) {}
}
