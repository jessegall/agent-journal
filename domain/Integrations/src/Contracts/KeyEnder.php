<?php

declare(strict_types=1);

namespace Domain\Integrations\Contracts;

use SensitiveParameter;

/**
 * A service that ends a key for good when it is asked with that key.
 */
interface KeyEnder extends VersionControl
{
    /**
     * Ends the key at the server; one that had ended already is fine.
     */
    public function endKey(string $server, #[SensitiveParameter] string $key): void;
}
