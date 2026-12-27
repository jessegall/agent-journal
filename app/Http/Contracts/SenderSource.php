<?php

declare(strict_types=1);

namespace App\Http\Contracts;

use Illuminate\Http\Request;

/**
 * Knows who sends a form or a file with a key of its own, such as the machine of a linked folder.
 */
interface SenderSource
{
    /**
     * Whether the key of the request is one it gave out.
     *
     * @param  Request  $request
     * @param  string  $address  the address the form or file is for
     * @return bool
     */
    public function knows(Request $request, string $address): bool;
}
