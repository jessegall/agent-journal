<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Automation\Attributes\ActionKey;
use Domain\Automation\Contracts\Action;
use Domain\Automation\Data\ActionDescriptionData;
use Domain\Automation\Data\OutcomeData;
use Domain\Automation\Dto\Execution;
use Override;

/**
 * An action that reaches the chat its value "team" names, which no action of the journal has.
 */
#[ActionKey(self::KEY)]
final readonly class NotifyTeam implements Action
{
    public const string KEY = 'desks.notify_team';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function describe(): ActionDescriptionData
    {
        return ActionDescriptionData::from([
            'label' => 'Notify a team',
            'doneLabel' => 'Notified',
            'needsText' => true,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function chatField(): Option
    {
        return new Some('team');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function assertTakes(array $input): void {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function perform(Execution $execution): OutcomeData
    {
        return OutcomeData::completed($execution->home);
    }
}
