<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

/**
 * A request that can hold the words somebody searches for in what its page belongs to.
 */
trait HoldsSearchedWords
{
    /**
     * The words searched for; blank for none.
     */
    public function words(): string
    {
        return $this->string('words')->toString();
    }
}
