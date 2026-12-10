<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use Illuminate\Http\Request;

/**
 * The value a page's scope is given, read from the request the page answers.
 */
interface ScopeValue
{
    /**
     * The value for the request.
     */
    public function of(Request $request): string;
}
