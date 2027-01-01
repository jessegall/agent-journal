<?php

declare(strict_types=1);

namespace Domain\Demos\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The page asks for the one-time code of the running demo.
 */
#[Scoped]
final class DemoTicketRequest extends DemoLaunchRequest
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
