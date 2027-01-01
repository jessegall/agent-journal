<?php

declare(strict_types=1);

namespace Domain\Demos\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * A press on Start or Try again.
 */
#[Scoped]
final class DemoStartRequest extends DemoLaunchRequest {
    /**
     * Only who manages the project starts it by hand.
     */
    public function authorize(): bool
    {
        return $this->manages();
    }
}
