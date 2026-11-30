<?php

declare(strict_types=1);

namespace App\Web\Declarations;

use App\Http\Components\Component\Component;
use App\Web\Contracts\SlotReader;
use App\Web\Creation\Exceptions\InvalidSurfacePolicy;
use App\Web\Values\WindowInstance;

final readonly class ComponentSlot
{
    /**
     * @param  class-string<Component>  $type
     * @param  class-string<SlotReader>  $reader
     */
    public function __construct(
        public string $path,
        public string $prop,
        public string $type,
        public string $reader,
        public TableSlot|null $table = null,
    ) {
        if (preg_match('/\A[a-z][a-z0-9-]*(?:\.[a-z][a-z0-9-]*)*\z/', $path) !== 1) {
            throw InvalidSurfacePolicy::at($path, 'A slot path must name each declared parent and its local key.');
        }

        if (preg_match('/\A[a-z][a-z0-9]*(?:_[a-z0-9]+)*\z/', $prop) !== 1) {
            throw InvalidSurfacePolicy::at($path, 'A slot prop must use lowercase words separated by underscores.');
        }
    }

    public function propFor(WindowInstance|null $instance): string
    {
        return $instance?->prop($this->prop) ?? $this->prop;
    }
}
