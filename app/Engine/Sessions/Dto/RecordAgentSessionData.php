<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ExternalId;

/**
 * What an agent's session on a driver keeps after a turn: the provider's own session id, the receipt of the image the
 * turn ran on and the account that has the conversation, always written together.
 */
final class RecordAgentSessionData extends JournalDto
{
    /**
     * @param  class-string<Driver>  $driver
     * @param  string  $providerSessionId
     * @param  Option<DriverImageData>  $driverImage  none for a run with no container image
     * @param  Option<string>  $accountId  the account that has the conversation; none when it is not known
     */
    public function __construct(
        public readonly string $driver,
        #[ExternalId('the driver')]
        public readonly string $providerSessionId,
        public readonly Option $driverImage,
        public readonly Option $accountId = new None(),
    ) {}
}
