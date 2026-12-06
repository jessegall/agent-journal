<?php

declare(strict_types=1);

namespace App;

final readonly class CoreCaller
{
    public function __construct(public SharedContract $contract) {}
}
