<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use Domain\Automation\Attributes\ActionKey;
use Domain\Automation\Contracts\Action;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Exceptions\RegistrationConflict;

/**
 * The actions of the domains that are on, by their key.
 */
final readonly class ActionRegistry
{
    public function __construct(private Journal $journal) {}

    /**
     * The action with the key; refused while the domain that supplies it is off.
     */
    public function actionOf(string $key): Action
    {
        $byKey = $this->journal->extensions()
            ->implementing(Action::class)
            ->keyedBy(ActionKey::class, 'value', RegistrationConflict::twoClasses(...));

        return Option::fromArraysValue($byKey, $key)
            ->getOrThrow(AutomationRefused::actionUnavailable())
            ->make();
    }
}
