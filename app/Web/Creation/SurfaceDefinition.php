<?php

declare(strict_types=1);

namespace App\Web\Creation;

use App\Web\Creation\Contracts\ContextPageBuilder;
use Spatie\LaravelData\Data;

final readonly class SurfaceDefinition
{
    /**
     * A drawn page names its component.
     *
     * @param  class-string<Data>  $type
     * @param  class-string<ContextPageBuilder>  $builder
     */
    public function __construct(public string $type, public string $builder, public string|null $component = null) {}
}
