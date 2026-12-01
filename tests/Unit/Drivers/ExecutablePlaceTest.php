<?php

declare(strict_types=1);

namespace Tests\Unit\Drivers;

use App\Agents\Drivers\Enums\ExecutablePlace;
use PHPUnit\Framework\TestCase;

/**
 * Which places sign a driver in with the machine's own login: the machine itself and a connected machine, which the
 * journal's saved accounts never reach.
 */
final class ExecutablePlaceTest extends TestCase
{
    public function test_only_the_machine_and_a_connected_machine_use_the_machines_own_login(): void
    {
        $usesMachineLogin = [];

        foreach (ExecutablePlace::cases() as $place) {
            $usesMachineLogin[$place->value] = $place->usesMachineLogin();
        }

        $this->assertSame(['host' => false, 'sealed' => true, 'image' => false, 'machine' => true], $usesMachineLogin);
    }
}
