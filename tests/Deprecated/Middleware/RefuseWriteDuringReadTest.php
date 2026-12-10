<?php

declare(strict_types=1);

namespace Tests\Deprecated\Middleware;

use App\Deprecated\Bus\Exceptions\ReadOnlyWriteRefused;
use App\Deprecated\Bus\Middleware\RefuseWriteDuringRead;
use App\Deprecated\Settings\Commands\SetSetting\SetSettingCommand;
use App\Deprecated\Settings\Dtos\SettingReference;
use App\Deprecated\Settings\Dtos\TextSettingValue;
use App\Deprecated\Settings\Setting\SettingRegistry;
use App\Deprecated\Support\Reads\ReadOnlyRange;
use Tests\Deprecated\Support\Entries\Attributes\TestsMiddleware;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * Before anything else checks it, every command run while something only reads is refused and writes nothing; once the
 * read ends, the same command runs.
 */
#[TestsMiddleware(RefuseWriteDuringRead::class)]
final class RefuseWriteDuringReadTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_command_run_while_a_condition_evaluates_is_refused_and_writes_nothing(): void
    {
        $this->journal->owner()->actAs('Owner');
        $command = new SetSettingCommand(
            new SettingReference(SettingRegistry::CORE, 'display_name'),
            new TextSettingValue('Renamed'),
            0,
        );

        $this->assertThrows(
            fn () => $this->app->make(ReadOnlyRange::class)->during(
                'a skill condition',
                fn () => $this->journal->run($command),
            ),
            ReadOnlyWriteRefused::class,
        );
        $this->assertSame(0, $this->journal->settingsRevision(SettingRegistry::CORE));

        $this->journal->run($command);
        $this->assertSame(1, $this->journal->settingsRevision(SettingRegistry::CORE));
    }
}
