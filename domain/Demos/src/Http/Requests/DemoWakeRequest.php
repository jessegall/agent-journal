<?php

declare(strict_types=1);

namespace Domain\Demos\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * A visible visit or a press that wakes a demo that fell asleep.
 */
#[Scoped]
final class DemoWakeRequest extends DemoLaunchRequest
{
    /**
     * Only who may work in the project of the demo; anyone else gets the missing page.
     */
    public function authorize(): bool
    {
        $this->demo();

        return true;
    }
}
