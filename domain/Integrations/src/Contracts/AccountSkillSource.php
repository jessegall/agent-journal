<?php

declare(strict_types=1);

namespace Domain\Integrations\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\Option;
use Domain\Integrations\Data\AccountSkillsData;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Gives the skills that are read before an account is used.
 */
interface AccountSkillSource
{
    /**
     * The skills of the account; none for a viewer who may not change them or an account that cannot be chosen.
     *
     * @param  Actor  $viewer
     * @param  IntegrationAccount  $account
     * @return Option<AccountSkillsData>
     */
    public function skillsFor(Actor $viewer, IntegrationAccount $account): Option;

    /**
     * The events after which they read anew.
     *
     * @return list<class-string<BusMessage>>
     */
    public function reloadSignals(): array;
}
