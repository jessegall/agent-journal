<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sharing;

use App\Deprecated\Resolvers\Sharing\ShareInstallationResolver;
use App\Deprecated\Sharing\Commands\HoldGatewayRun\HoldGatewayRunCommand;
use App\Deprecated\Sharing\Exceptions\GatewayRunStale;
use App\Deprecated\Sharing\Models\ShareInstallation;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Commands\Sharing\SharingTestCase;

/**
 * A run holds the gateways, holding them again keeps them, and a newer run takes them over from an older one, which is
 * then refused.
 */
#[TestsCommand(HoldGatewayRunCommand::class)]
final class HoldGatewayRunTest extends SharingTestCase
{
    use RefreshHookDatabase;

    private const string FIRST_RUN = '01JD8X0G9M3QZ6V4K2RUN0000A';

    private const string SECOND_RUN = '01JD8X0G9M3QZ6V4K2RUN0000B';

    public function test_a_run_holds_the_gateways_and_keeps_them(): void
    {
        $this->journal->asSystem(new HoldGatewayRunCommand(self::FIRST_RUN));
        $this->journal->asSystem(new HoldGatewayRunCommand(self::FIRST_RUN));

        $this->assertSame(self::FIRST_RUN, $this->installation()->run_id);
    }

    public function test_a_newer_run_takes_over_and_the_older_one_is_refused(): void
    {
        $this->journal->asSystem(new HoldGatewayRunCommand(self::FIRST_RUN));
        $this->journal->asSystem(new HoldGatewayRunCommand(self::SECOND_RUN));

        $this->assertThrows(
            fn () => $this->journal->asSystem(new HoldGatewayRunCommand(self::FIRST_RUN)),
            GatewayRunStale::class,
        );

        $this->assertSame(self::SECOND_RUN, $this->installation()->run_id);
    }

    private function installation(): ShareInstallation
    {
        return ShareInstallationResolver::one(ShareInstallation::INSTALLATION_ID)->resolve();
    }
}
