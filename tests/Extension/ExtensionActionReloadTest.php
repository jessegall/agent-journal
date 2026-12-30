<?php

declare(strict_types=1);

namespace Tests\Extension;

use Tests\Everything\Calls\CommandList;
use Tests\Everything\Calls\EndpointList;
use Tests\PageActions\PressedAction;
use Tests\PageActions\PressesPageActions;
use Tests\PageSwitches\PageTestCase;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\Extensions\MakesExtensionWorld;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Presses every action of the extension that its pages offer, and proves that its response brings what it changed.
 */
#[WalkerTest]
#[TimeLimit(120, 'it presses every action a page offers, and opens the page anew after each')]
final class ExtensionActionReloadTest extends PageTestCase
{
    use MakesExtensionWorld;
    use PressesPageActions;

    protected function presses(string $name): bool
    {
        $commands = array_map(class_basename(...), CommandList::of($this->app));

        $routes = array_filter(
            $this->router()->getRoutes()->getRoutes(),
            EndpointList::isWalked(...),
        );

        return in_array($name, [...$commands, ...array_map(PressedAction::nameOfRoute(...), $routes)], true);
    }
}
