<?php

declare(strict_types=1);

namespace App\Http\Requests\Sharing\Concerns;

/**
 * The share a management route names.
 *
 * @deprecated
 */
trait ParsesShareId
{
    public function shareId(): string
    {
        return (string) $this->route('share');
    }
}
