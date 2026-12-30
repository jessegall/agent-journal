<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use Domain\Artifacts\Http\Resolvers\SystemComponentReader;
use Illuminate\Container\Attributes\Scoped;

/**
 * The request of one component of a design system; not found when the system has none of the name.
 */
#[Scoped]
final class SystemComponentRequest extends SystemRequest
{
    /**
     * @param  SystemComponentReader  $components
     * @return bool
     */
    public function authorize(SystemComponentReader $components): bool
    {
        abort_unless($components->has($this->record(), $this->component()), 404);

        return true;
    }

    /**
     * The name of the component the address names.
     */
    public function component(): string
    {
        return (string) $this->route('component');
    }
}
