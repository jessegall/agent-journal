<?php

declare(strict_types=1);

namespace Tests\Install;

use Override;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;
use Tests\Support\ShellRun;

/**
 * The step of the image build that installs the Composer packages, against a Composer that needs a sign-in for a private
 * package.
 */
#[ScriptTest('.docker/app/install-packages.sh')]
final class InstallPackagesScriptTest extends EngineTestCase
{
    /**
     * A composer that notes how it was called, and refuses a private package without the made-up key.
     */
    private const string PRIVATE_COMPOSER = <<<'SH'
        #!/bin/sh
        echo "$*" >> "$HOME/composer-calls"
        [ "${COMPOSER_AUTH:-}" = '{"github-oauth":{"github.com":"made-up-key"}}' ]
        SH;

    private RecordedDocker|null $world = null;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->world?->stop();

        parent::tearDown();
    }

    public function test_public_packages_install_at_once_without_the_key(): void
    {
        $run = $this->install("#!/bin/sh\necho \"\$* \${COMPOSER_AUTH:-no key}\" >> \"\$HOME/composer-calls\"\n", 'made-up-key');

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame(['install --no-dev no key'], $this->composerCalls());
    }

    public function test_a_private_package_installs_with_the_key_in_the_environment_alone(): void
    {
        $run = $this->install(self::PRIVATE_COMPOSER, 'made-up-key');

        $this->assertTrue($run->hasSucceeded(), $run->errorOutput);
        $this->assertSame(['install --no-dev', 'install --no-dev'], $this->composerCalls());
        $this->assertStringNotContainsString('made-up-key', $run->output.$run->errorOutput);
    }

    public function test_a_private_package_without_a_key_fails_and_says_to_connect_github(): void
    {
        $run = $this->install(self::PRIVATE_COMPOSER, '');

        $this->assertFalse($run->hasSucceeded());
        $this->assertStringContainsString('Connect GitHub', $run->errorOutput);
    }

    /**
     * Runs the script with this Composer and this key.
     */
    private function install(string $composer, string $key): ShellRun
    {
        $world = $this->world();
        $script = base_path('.docker/app/install-packages.sh');

        $world->addExecutable('composer', $composer);

        file_put_contents("{$world->home}/key", $key);
        file_put_contents("{$world->home}/run.sh", "exec sh {$script} {$world->home}/key --no-dev\n");

        return $world->run("{$world->home}/run.sh");
    }

    /**
     * How Composer was called, each call as its arguments.
     *
     * @return list<string>
     */
    private function composerCalls(): array
    {
        return file("{$this->world()->home}/composer-calls", FILE_IGNORE_NEW_LINES) ?: [];
    }

    /**
     * The shell world the script runs in.
     */
    private function world(): RecordedDocker
    {
        $this->world ??= RecordedDocker::missing();

        return $this->world;
    }
}
