<?php

declare(strict_types=1);

namespace App\Http\AppContext\Contracts;

/**
 * A domain that sends props of its own with every signed-in page, such as the count its top bar section shows.
 */
interface SharedPropsProvider
{
    /**
     * The props to share: each by its name, or under a numeric key a value or data class that provides its own props.
     *
     * @return array<array-key, mixed>
     */
    public function sharedProps(): array;
}
