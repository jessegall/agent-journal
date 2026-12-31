<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use App\Engine\Data\CommandData;
use App\Engine\Domains\Contracts\Domain;
use Domain\Core\Inboxes\Enums\InboxListing;

/**
 * Which extension a chat is of, and whether it stands in the lists.
 */
final class InboxListingData extends CommandData
{
    /**
     * @param  class-string<Domain>  $extensionDomain  a domain of the extension
     * @param  InboxListing  $listing
     */
    public function __construct(
        public readonly string $extensionDomain,
        public readonly InboxListing $listing,
    ) {}

    /**
     * The values.
     *
     * @param  class-string<Domain>  $extensionDomain
     * @param  InboxListing  $listing
     * @return static
     */
    public static function new(string $extensionDomain, InboxListing $listing): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
