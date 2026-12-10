<?php

declare(strict_types=1);

namespace App\Http\AppContext\Contracts;

/**
 * A domain that sends props of its own with every signed-in page, such as the count its top bar section shows.
 */
interface SharedPropsProvider
{
    /**
     * The props to share, by name.
     *
     * @return array<string, mixed>
     */
    public function sharedProps(): array;
}
