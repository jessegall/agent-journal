<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Contracts;

/**
 * A service whose address another device signed in to the same account can take over.
 */
interface SharedAddressTunnel
{
    /**
     * What to know about its address, in a few words.
     */
    public function addressCaution(): string;
}
