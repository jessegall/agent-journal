<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;

/**
 * What is chosen on the page of a new chat before you choose anything: what your newest chat runs on.
 */
final class NewChatStartData extends JournalData
{
    /**
     * @param  Option<string>  $account  none while there is no account
     * @param  Option<string>  $model
     * @param  Option<string>  $effort
     * @param  Option<string>  $profile
     * @param  Option<string>  $project  none to start without a project
     */
    public function __construct(
        public readonly Option $account,
        public readonly Option $model,
        public readonly Option $effort,
        public readonly Option $profile,
        public readonly Option $project,
    ) {}
}
