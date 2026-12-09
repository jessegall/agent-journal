<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Resolvers;

use App\Accounts\Data\DriverMethodsData;
use App\Drivers\DriverService;
use App\Http\Pages\Accounts\Resolvers\AccountAddFormDataResolver;
use App\Http\Pages\PageDataResolver;
use App\Http\Pages\Setups\Data\SetupDriverChoiceData;
use Illuminate\Container\Attributes\Scoped;

/**
 * The drivers the setup's account step offers to sign in to, each with whose account it takes.
 *
 * @extends PageDataResolver<list<SetupDriverChoiceData>>
 */
#[Scoped]
final class DriverChoicesDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly AccountAddFormDataResolver $addForm,
        private readonly DriverService $drivers,
    ) {}

    /**
     * @return list<SetupDriverChoiceData>
     */
    protected function resolveValue(): array
    {
        return array_values(array_map($this->choiceOf(...), $this->addForm->resolve()->methods));
    }

    private function choiceOf(DriverMethodsData $methods): SetupDriverChoiceData
    {
        $driver = $this->drivers->get($methods->driver);
        $line = "Sign in with your {$driver->accountProvider()} account.";

        return new SetupDriverChoiceData($methods->driver, $driver->label(), $line);
    }
}
