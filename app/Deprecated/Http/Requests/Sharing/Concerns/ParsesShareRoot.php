<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Sharing\Concerns;

/**
 * For a sharing request whose route names the root record as users name it, such as doc 12.
 *
 * @deprecated
 */
trait ParsesShareRoot
{
    /**
     * The root as it was named, such as doc 12.
     */
    public function rootReference(): string
    {
        return (string) $this->route('reference');
    }
}
