<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Notifications\Tests\Support\ResolvesNotifications;
use Domain\Scripts\Commands\CompileScript\CompileScriptCommand;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Events\ScriptCompiled;
use Domain\Scripts\Jobs\CompileScriptsAgain;
use Domain\Scripts\Language\ScriptRegistry;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Runs\CompiledScriptCache;
use Domain\Scripts\Tests\Fixtures\EchoKeyword;
use Domain\Scripts\Tests\Fixtures\EchoWordsDomain;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Facades\DB;
use Override;
use RuntimeException;

#[CommandTest(CompileScriptCommand::class)]
final class CompileScriptTest extends EngineTestCase
{
    use ResolvesNotifications;

    /**
     * The trigger.
     */
    private const string TRIGGER = 'Journal.Agents.Hooks.StopRequested';

    public function test_a_script_whose_word_is_gone_keeps_what_it_misses_and_its_writer_is_notified_once(): void
    {
        $this->recordNotifications();

        $writer = $this->actor();
        $scriptId = $this->createEchoScript();

        $this->switchEchoWordsOff();

        $this->dispatch(new CompileScriptCommand($scriptId, new Some('User')));
        $this->dispatch(new CompileScriptCommand($scriptId, new Some('User')));

        $this->assertSame([EchoKeyword::words()], Script::query()->findOrFail($scriptId)->missing);
        $this->assertCount(1, $this->notificationsCreated());
        $this->assertCount(1, $this->notificationTextsFor($writer->actorId()));
    }

    public function test_the_job_leaves_a_script_whose_words_did_not_change(): void
    {
        $this->recordNotifications();

        $this->actor();

        $scriptId = $this->createEchoScript();

        $this->switchEchoWordsOff();

        $this->app->call([new CompileScriptsAgain(), 'handle']);
        $this->app->call([new CompileScriptsAgain(), 'handle']);

        $this->assertSame([EchoKeyword::words()], Script::query()->findOrFail($scriptId)->missing);
        $this->assertCount(1, $this->notificationsCreated());
    }

    public function test_the_job_reads_no_script_while_the_words_stay_the_same(): void
    {
        $this->actor();

        $this->createEchoScript();

        $this->app->call([new CompileScriptsAgain(), 'handle']);

        DB::enableQueryLog();

        $this->app->call([new CompileScriptsAgain(), 'handle']);

        $scriptReads = array_filter(
            DB::getQueryLog(),
            static fn (array $query): bool => str_contains($query['query'], 'scripts'),
        );

        $this->assertSame([], $scriptReads);
    }

    public function test_a_script_runs_again_once_its_word_is_back(): void
    {
        $this->actor();

        $scriptId = $this->createEchoScript();

        $this->switchEchoWordsOff();

        $this->app->call([new CompileScriptsAgain(), 'handle']);

        $this->assertSame([], $this->domain(CompiledScriptCache::class)->blocksOf(self::TRIGGER));

        $this->switchEchoWordsOn();

        $this->app->call([new CompileScriptsAgain(), 'handle']);

        $this->assertSame([], Script::query()->findOrFail($scriptId)->missing);
        $this->assertCount(1, $this->domain(CompiledScriptCache::class)->blocksOf(self::TRIGGER));
    }

    public function test_a_compile_raises_one_compiled_event(): void
    {
        $this->actor();

        $scriptId = $this->createEchoScript();

        $this->recordEvents();

        $this->dispatch(new CompileScriptCommand($scriptId, new Some('User')));

        $this->assertRaisedTimes(ScriptCompiled::class, 1);
    }

    public function test_the_job_compiles_again_after_a_run_that_failed(): void
    {
        $this->actor();

        $scriptId = $this->createEchoScript();

        $this->switchEchoWordsOff();

        $bus = $this->domain(CommandBus::class);
        $failingBus = $this->createStub(CommandBus::class);

        $failingBus->method('dispatch')->willThrowException(new RuntimeException());

        $this->app->instance(CommandBus::class, $failingBus);

        $this->assertThrows(fn () => $this->app->call([new CompileScriptsAgain(), 'handle']), RuntimeException::class);

        $this->app->instance(CommandBus::class, $bus);

        $this->app->call([new CompileScriptsAgain(), 'handle']);

        $this->assertSame([EchoKeyword::words()], Script::query()->findOrFail($scriptId)->missing);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [EchoWordsDomain::class];
    }

    /**
     * Saves a script whose agents read an ECHO when they stop, and gives its id.
     */
    private function createEchoScript(): string
    {
        return $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                CreateScriptData::new(
                    name: 'Echo',
                    source: "GLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON Journal.Agents.Hooks.StopRequested AS hook\n  ECHO \"stopped\"\nEND\n",
                ),
            ),
        )
            ->id;
    }

    /**
     * Switches the test domain that gives ECHO off, as a journal whose domain was switched off starts again.
     */
    private function switchEchoWordsOff(): void
    {
        $config = $this->domain(Repository::class);
        $domains = array_diff($config->get('journal.domains'), [EchoWordsDomain::class]);

        $config->set('journal.domains', array_values($domains));

        $this->app->forgetInstance(DomainRegistry::class);
        $this->app->forgetInstance(CompiledScriptCache::class);
        $this->app->forgetInstance(ScriptRegistry::class);
    }

    /**
     * Switches the test domain that gives ECHO on again.
     */
    private function switchEchoWordsOn(): void
    {
        $config = $this->domain(Repository::class);

        $config->set('journal.domains', [...$config->get('journal.domains'), EchoWordsDomain::class]);

        $this->app->forgetInstance(DomainRegistry::class);
        $this->app->forgetInstance(CompiledScriptCache::class);
        $this->app->forgetInstance(ScriptRegistry::class);
    }
}
