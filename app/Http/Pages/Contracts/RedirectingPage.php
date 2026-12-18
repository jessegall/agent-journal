<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Options\Option;

/**
 * A page that sends the visitor to another address instead of rendering when it has one.
 */
interface RedirectingPage
{
    /**
     * The address to go to; none when the page renders.
     *
     * @return Option<string>
     */
    public function redirection(): Option;
}
