<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\AppContext\Contracts;

/**
 * Props a domain adds to every page beside the app context, such as the problems pill; a domain that is off adds none.
 *
 * @deprecated
 */
interface SharedPageDataProvider
{
    /**
     * The Inertia props by name; a viewer who may not see them gets none.
     *
     * @return array<string, mixed>
     */
    public function props(): array;
}
