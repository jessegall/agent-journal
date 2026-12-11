<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Concerns;

use Illuminate\Http\JsonResponse;
use Tests\Fixtures\DataExits\Data\ReturnNote;

/**
 * A refusal that answers with a return note.
 */
trait RendersReturnNote
{
    public function render(): JsonResponse
    {
        $note = new ReturnNote('Out of stock');

        return new JsonResponse($note, 409);
    }
}
