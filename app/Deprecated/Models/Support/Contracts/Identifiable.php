<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support\Contracts;

/**
 * @deprecated
 */
interface Identifiable
{
    /**
     * The type the record is linked and found by.
     */
    public function identityType(): string;

    /**
     * The id the record is linked and found by.
     */
    public function identityId(): string;
}
