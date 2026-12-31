<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request of the page where an added user joins, which names that user in its address.
 */
#[Scoped]
final class JoinPageRequest extends JoinRequest
{
    /**
     * The id of the user the address is for, as the signed link wrote it.
     */
    public function userId(): string
    {
        return (string) $this->route()?->originalParameter('user');
    }
}
