<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Setups\Resolvers;

use App\Deprecated\Accounts\Data\DriverMethodsData;
use App\Deprecated\Drivers\DriverService;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Pages\Setups\Data\SetupDriverChoiceData;
use Illuminate\Container\Attributes\Scoped;
use App\Deprecated\Http\Pages\Setups\Resolvers\AddMethodsDataResolver;

/**
 * The drivers the setup's account step offers to sign in to, each with whose account it takes.
 *
 * @extends PageDataResolver<list<SetupDriverChoiceData>>
 */
#[Scoped]
final class DriverChoicesDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly AddMethodsDataResolver $methods,
        private readonly DriverService $drivers,
    ) {}

    /**
     * @return list<SetupDriverChoiceData>
     */
    protected function resolveValue(): array
    {
        return array_map($this->choiceOf(...), $this->methods->resolve());
    }

    private function choiceOf(DriverMethodsData $methods): SetupDriverChoiceData
    {
        $driver = $this->drivers->get($methods->driver);
        $line = "Sign in with your {$driver->accountProvider()} account.";

        return new SetupDriverChoiceData($methods->driver, $driver->label(), $line);
    }
}
