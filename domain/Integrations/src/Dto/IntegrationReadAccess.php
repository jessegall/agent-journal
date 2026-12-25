<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * What reading a service with an account takes: the service, and where the account's sealed token stands and under whom.
 */
final class IntegrationReadAccess extends JournalDto
{
    public function __construct(
        public readonly IntegrationManifestData $service,
        public readonly KeyPermit $permit,
    ) {}

    /**
     * The access the permit gives to the account; refused unless its reads are approved.
     */
    public static function of(IntegrationAccount $account, KeyPermit $permit): self
    {
        $account->assertReadable();

        return new self($account->service(), $permit);
    }
}
