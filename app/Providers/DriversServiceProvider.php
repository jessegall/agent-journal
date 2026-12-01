<?php

declare(strict_types=1);

namespace App\Providers;

use App\Agents\Drivers\ClaudeCode\ClaudeCodeArguments;
use App\Agents\Drivers\ClaudeCode\ClaudeCodeModelAnswer;
use App\Agents\Drivers\ClaudeCode\ClaudeCodeSignInEnvironment;
use App\Agents\Drivers\ClaudeCode\ClaudeFirstRun;
use App\Agents\Drivers\ClaudeCode\ClaudeKeySignIn;
use App\Agents\Drivers\ClaudeCode\ClaudeSignIn;
use App\Agents\Drivers\ClaudeCode\ClaudeTokenSignIn;
use App\Agents\Drivers\Codex\CodexArguments;
use App\Agents\Drivers\Contracts\DriverCatalogue as DriverCatalogueContract;
use App\Agents\Drivers\Contracts\PinnedBuilds;
use App\Agents\Drivers\Hooks\HookReplies;
use App\Agents\Drivers\Setup\DriverProfileRegistry;
use App\Agents\Drivers\Setup\DriverSetup;
use App\Agents\Drivers\Setup\ModelCheck;
use App\Agents\Drivers\Setup\SignInSetup;
use App\Agents\SignInEgress;
use App\Files\Contracts\Files;
use App\Reflection\Contracts\ReflectorFactory;
use App\Support\SignInProcess;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

/**
 * Holds the one driver registry, with the four default drivers registered in it.
 */
final class DriversServiceProvider extends ServiceProvider
{
    /**
     * How long Codex's model check may take: Codex retries a refused request ten times.
     */
    private const int CODEX_MODEL_CHECK_SECONDS = 90;

    public function register(): void
    {
        // Scoped, so each request's sandbox builds its drivers and their commands in its own container under Octane.


        $this->app->scoped(DriverProfileRegistry::class, fn (Application $app) => new DriverProfileRegistry(
            $app,
            $app->make(DriverCatalogueContract::class),
            $app->make(PinnedBuilds::class),
            $app->make(HookReplies::class),
            $app->make(Files::class),
            $app->make(SignInEgress::class),
            self::setups($app->make('config'), $app->make(ReflectorFactory::class)),
        ));
    }

    private static function codex(string $signInExecutable, ReflectorFactory $reflectors): DriverSetup
    {
        $driver = CodexArguments::EXECUTABLE;

    }

    /**
     * What every driver's setup holds before its own differences: the account's folder where a contained start finds
     * it, and the reference an account start reaches the journal by. A fix here lands for every driver.
     */

    /**
     * How the journal starts each driver family it ships.
     *
     * @return list<DriverSetup>
     */
    public static function setups(Repository $config, ReflectorFactory $reflectors): array
    {
        return [
            self::claudeCode($config->string('journal.accounts.claude_program'), $reflectors),
            self::codex($config->string('journal.accounts.codex_program'), $reflectors),
        ];
    }

    private static function claudeCode(string $signInExecutable, ReflectorFactory $reflectors): DriverSetup
    {
        $installed = ClaudeCodeArguments::INSTALLED_EXECUTABLE;

    }

    private static function claudeSignIn(string $executable): SignInSetup
    {
        return new SignInSetup(
            executable: $executable,
            environment: ClaudeCodeSignInEnvironment::class,
            modelCheck: new ModelCheck(
                [
                    '-p',
                    'Reply with OK.',
                    '--output-format',
                    'json',
                    '--max-turns',
                    '1',
                    '--tools',
                    '',
                    '--no-session-persistence',
                ],
                ClaudeCodeModelAnswer::class,
                SignInProcess::CHECK_SECONDS_LIMIT,
            ),
            signOut: ['auth', 'logout'],
            methods: [ClaudeSignIn::class, ClaudeTokenSignIn::class, ClaudeKeySignIn::class],
            firstRuns: [ClaudeFirstRun::class],
        );
    }
}
