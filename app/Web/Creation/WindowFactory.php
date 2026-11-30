<?php

declare(strict_types=1);

namespace App\Web\Creation;

use Spatie\LaravelData\Data;
use App\Web\Creation\Contracts\ContextWindowBuilder;

/** @extends SurfaceFactory<ContextWindowBuilder> */
final class WindowFactory extends SurfaceFactory
{
    public function __construct()
    {
        parent::__construct('window', ContextWindowBuilder::class, Data::class);
    }
}
