<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use SensitiveParameter;

/**
 * The client a user made at a service for the journal to sign in as, for a service where the journal cannot make one.
 */
final class GivenClientData extends JournalData
{
    /**
     * @param  string  $name  the id the service gave the client
     * @param  Option<string>  $secret
     * @param  Option<string>  $scopes  what to ask access to, with spaces between; none for all the service names
     */
    public function __construct(
        public readonly string $name,
        #[SensitiveParameter]
        public readonly Option $secret,
        public readonly Option $scopes,
    ) {}
}
