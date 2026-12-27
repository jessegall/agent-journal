<?php

declare(strict_types=1);

namespace Domain\Integrations\Contracts;

use Domain\Integrations\Dto\KeyDetails;
use SensitiveParameter;

/**
 * A service that says of a key when it ends and how far it reaches.
 */
interface KeyDetailsReader extends VersionControl
{
    /**
     * What the service at the server says of the key.
     */
    public function detailsOf(string $server, #[SensitiveParameter] string $key): KeyDetails;
}
