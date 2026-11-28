<?php

declare(strict_types=1);

namespace App\Problems\Values;

use App\Values\ChosenAccount;

/**
 * A new agent the owner starts to help: its program, model and account, the saved default when none is chosen.
 */
final readonly class ProblemHelpStart
{
    public function __construct(
        public string $driver,
        public string $model,
        public ?ChosenAccount $account,
    ) {}
}
