<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Utils\Contracts\Reader;

/**
 * Gives a page value and the signals that change it.
 *
 * @template-covariant Answer
 *
 * @extends Reader<Answer>
 */
interface PageReader extends Reader
{
    /**
     * Gives the event groups and exact broadcasts that change the answer.
     *
     * @return list<class-string|array{broadcastName: string}>
     */
    public function reloadSignals(): array;
}
