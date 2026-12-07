<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use Domain\Scripts\Data\ScriptSource;
use App\Support\Reflection\Reflector;
use Spatie\LaravelData\Data;

final class ScriptDiff extends Data
{
    public function __construct(public readonly ScriptSource $before, public readonly ScriptSource $after) {}

    /**
     * Whether the script changed, compared by what it holds rather than by the objects that carry it.
     */
    public function isChange(): bool
    {
        return ! Reflector::propertiesMatch($this->before, $this->after);
    }
}
