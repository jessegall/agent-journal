<?php

declare(strict_types=1);

namespace Tests\Middleware;

use App\Bus\CommandMiddleware\RefuseWritesDuringReads;
use App\Bus\Exceptions\ReadOnlyWriteRefused;
use App\Settings\Commands\SetStringSetting\SetStringSettingCommand;
use App\Settings\Dtos\SettingReference;
use App\Settings\Setting\SettingRegistry;
use App\Support\Reads\ReadOnlyStretch;
use Tests\Support\Entries\Attributes\TestsMiddleware;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * Before anything else checks it, every command run while something only reads is refused and writes nothing; once the
 * read ends, the same command runs.
 */
#[TestsMiddleware(RefuseWritesDuringReads::class)]
final class RefuseWritesDuringReadsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_command_run_while_a_condition_evaluates_is_refused_and_writes_nothing(): void
    {
        $this->journal->owner()->actAs('Owner');
        $command = new SetStringSettingCommand(new SettingReference(SettingRegistry::CORE, 'display_name'), 'Renamed', 0);

        $this->assertThrows(
            fn () => $this->app->make(ReadOnlyStretch::class)->during('a skill condition', fn () => $this->journal->run($command)),
            ReadOnlyWriteRefused::class,
        );
        $this->assertSame(0, $this->journal->settingsRevision(SettingRegistry::CORE));

        $this->journal->run($command);
        $this->assertSame(1, $this->journal->settingsRevision(SettingRegistry::CORE));
    }
}
