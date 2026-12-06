<?php

declare(strict_types=1);

namespace Domain\Importer;

use App\OnlyImported;
use App\SharedContract;

final readonly class Caller
{
    public function __construct(public OnlyImported $value, public SharedContract $contract) {}
}
