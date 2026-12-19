<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use App\Engine\Testing\Attributes\ScriptTest;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\RecordedDocker;
use Override;

#[ScriptTest('domain/Terminals/resources/terminal/switch-key.sh')]
final class SwitchKeyScriptTest extends EngineTestCase
{
    private RecordedDocker|null $docker = null;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->docker?->stop();

        parent::tearDown();
    }

    public function test_the_screen_marks_the_current_key_and_keeps_the_one_chosen(): void
    {
        $docker = $this->worldWithBundle();

        $run = $docker->run("{$docker->home}/bundle/switch-key.sh", [
            'CHOICE' => 'F5',
            'XDG_CONFIG_HOME' => "{$docker->home}/config",
            'JOURNAL_BUNDLE' => "{$docker->home}/bundle",
        ]);

        $values = json_decode((string) file_get_contents("{$docker->home}/values"), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);
        $this->assertSame('chosen', $values['mark_F12']);
        $this->assertSame('option', $values['mark_off']);
        $this->assertSame("F5\n", file_get_contents("{$docker->home}/config/journal/switch-key"));
    }

    public function test_off_is_kept_as_off(): void
    {
        $docker = $this->worldWithBundle();

        $docker->run("{$docker->home}/bundle/switch-key.sh", [
            'CHOICE' => 'off',
            'XDG_CONFIG_HOME' => "{$docker->home}/config",
            'JOURNAL_BUNDLE' => "{$docker->home}/bundle",
        ]);

        $this->assertSame("off\n", file_get_contents("{$docker->home}/config/journal/switch-key"));
    }

    /**
     * A client bundle with the switch key script, its libraries and texts, and a mock for the menu library.
     */
    private function worldWithBundle(): RecordedDocker
    {
        $this->docker = RecordedDocker::missing();

        $project = dirname(__DIR__, 4);
        $scripts = "{$project}/domain/Terminals/resources/terminal";
        $shared = "{$project}/resources/terminal";
        $bundle = "{$this->docker->home}/bundle";

        mkdir("{$bundle}/lib", 0755, true);

        copy("{$scripts}/switch-key.sh", "{$bundle}/switch-key.sh");
        copy("{$scripts}/lib/switch-key.sh", "{$bundle}/lib/switch-key.sh");
        copy("{$shared}/lib/texts.sh", "{$bundle}/lib/texts.sh");
        copy("{$shared}/texts.tsv", "{$bundle}/texts.tsv");
        copy(dirname(__DIR__, 4).'/tests/Fixtures/TerminalMenu/switch-key/menu.sh', "{$bundle}/lib/menu.sh");

        return $this->docker;
    }
}
