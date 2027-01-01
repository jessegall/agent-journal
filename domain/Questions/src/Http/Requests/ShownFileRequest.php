<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * A request for one file a question shows, named by its version and place.
 */
#[Scoped]
final class ShownFileRequest extends QuestionRequest
{
    /**
     * The version of the question the address names.
     */
    public function version(): int
    {
        return (int) $this->route('version');
    }

    /**
     * The place of the file in that version, from 0.
     */
    public function position(): int
    {
        return (int) $this->route('position');
    }
}
