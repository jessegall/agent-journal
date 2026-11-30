<?php

declare(strict_types=1);

namespace App\Web\Creation;

use App\Web\Creation\Contracts\ContextPageBuilder;
use App\Web\Creation\Contracts\ContextWindowBuilder;
use Spatie\LaravelData\Data;

final readonly class SurfaceDefinition
{
    /**
     * A drawn page names its component; a window names none, since Home finds a window's component by its key.
     *
     * @param  class-string<Data>  $type
     * @param  class-string<ContextPageBuilder|ContextWindowBuilder>  $builder
     */
    public function __construct(public string $type, public string $builder, public string|null $component = null) {}
}
