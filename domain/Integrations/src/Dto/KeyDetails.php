<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Integrations\Enums\KeyScope;

/**
 * What a service says of a key: the day it stops working and how far it reaches. Either is left out when the service
 * does not say it.
 */
final class KeyDetails extends JournalDto
{
    /**
     * @param  Option<CarbonImmutable>  $endsOn
     * @param  Option<KeyScope>  $scope
     */
    public function __construct(
        public readonly Option $endsOn = new None(),
        public readonly Option $scope = new None(),
    ) {}
}
