<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD)]
final readonly class Update {}
