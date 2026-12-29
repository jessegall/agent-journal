<?php

declare(strict_types=1);

namespace Tests\Drivers\Codex;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Drivers\Codex\Model;
use App\Drivers\Codex\ModelReader;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\DriverReleaseLog;
use App\Engine\Drivers\Dto\DriverLock;
use App\Engine\Options\Some;
use App\Engine\Drivers\Dto\AgentChoice;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Models\Profile;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ModelReader::class)]
final class ModelReaderTest extends EngineTestCase
{
    public function test_the_models_that_ship_with_the_journal_are_there_from_the_start(): void
    {
        $this->assertSame(Model::cases(), new CodexAccountProvider()->models()->all());
    }

    public function test_how_much_the_context_of_a_model_holds_is_known_once_codex_listed_it(): void
    {
        $this->useCodexWith('gpt-7-sol:900000', 'gpt-7-terra', 'gpt-7-astra:');

        $reader = $this->app->make(ModelReader::class);

        $this->assertSame(900_000, $reader->contextWindowOf('gpt-6.2-sol')->get());
        $this->assertSame(272_000, $reader->contextWindowOf('gpt-6-luna')->get());
        $this->assertTrue($reader->contextWindowOf('gpt-7-terra')->isEmpty());
        $this->assertTrue($reader->contextWindowOf('gpt-7-astra')->isEmpty());
        $this->assertSame('gpt-7-sol', new CodexAccountProvider()->models()->modelOf('gpt-6.2-sol')->key());
        $codex = new CodexAccountProvider();

        $this->assertSame([], $codex->models()->compactWindows($codex->models()->modelOf('gpt-7-terra')));
    }

    public function test_the_newest_of_each_family_shows_and_a_new_family_comes_last(): void
    {
        $this->useCodexWith('gpt-6.3-astra', 'gpt-7.10-sol', 'gpt-7.9-sol', 'gpt-6-sol', 'gpt-7-nova', 'gpt-5.5');

        $labels = array_map(
            static fn (DriverModel $model): string => $model->label(),
            new CodexAccountProvider()->models()->all(),
        );

        $this->assertSame(['Sol 7.10', 'Luna 6', 'Terra 6.1', 'Astra 6.3', 'Nova 7'], $labels);
    }

    public function test_an_agent_on_an_earlier_version_moves_to_the_newest_of_that_family(): void
    {
        $this->useCodexWith('gpt-7-sol');

        $codex = new CodexAccountProvider();

        $this->assertSame('gpt-7-sol', $codex->models()->modelOf('gpt-6.2-sol')->key());
        $this->assertSame('Sol 7', $codex->models()->labelOf('gpt-6.2-sol'));
        $this->assertTrue($codex->models()->find('gpt-7-unknown')->isEmpty());
        $this->assertTrue($codex->models()->find('opus')->isEmpty());
    }

    public function test_a_profile_and_a_dispatch_with_an_earlier_name_run_the_newest_of_that_family(): void
    {
        $this->useCodexWith('gpt-7-sol');

        $codex = new CodexAccountProvider();

        $this->actor();

        $profile = $this->dispatch(new CreateProfileCommand(CreateProfileData::new(
            name: 'Builder',
            driver: $codex,
            model: 'gpt-6.2-sol',
            brief: '',
            effort: 'high',
        )));

        $chosen = new AgentChoice(new ClaudeAccountProvider(), 'opus', 'high')->with(
            $this->app->make(AccountProviderRegistry::class),
            offered: [],
            model: new Some('gpt-6.2-sol'),
        );

        $this->assertSame('gpt-7-sol', Profile::query()->findOrFail($profile->id)->model);
        $saved = Profile::query()->findOrFail($profile->id)->getRawOriginal('choices');
        $this->assertStringContainsString('"gpt-7-sol"', $saved);
        $this->assertSame('gpt-7-sol', $chosen->model);
        $this->assertTrue($chosen->driver->equals($codex));
    }

    /**
     * Has the agents run on a newer Codex that lists the models.
     */
    private function useCodexWith(string ...$models): void
    {
        $releases = $this->app->make(DriverReleaseLog::class);

        $releases->keep(CodexAccountProvider::KEY, new DriverLock('@openai/codex', '99.0.0', '{}', '{}'));
        $releases->use(CodexAccountProvider::KEY, '99.0.0', array_values($models));
    }
}
