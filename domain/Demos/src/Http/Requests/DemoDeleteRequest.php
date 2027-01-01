<?php

declare(strict_types=1);

namespace Domain\Demos\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * A confirmed Delete.
 */
#[Scoped]
final class DemoDeleteRequest extends DemoLaunchRequest
{
    /**
     * Only who manages the project may do this.
     */
    public function authorize(): bool
    {
        return $this->manages();
    }
}
