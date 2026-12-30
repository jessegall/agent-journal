<?php

declare(strict_types=1);

namespace Tests\Engine\Publishing;

use App\Engine\Domains\ClassSelection;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Publishing\AgentFileGatherer;
use App\Engine\Publishing\Dto\PublicationPath;
use App\Engine\Publishing\Dto\PublicationRequest;
use App\Engine\Publishing\Enums\PublicationRoot;
use App\Engine\Publishing\Exceptions\PublicationRefused;
use App\Engine\States\CurrentWalk;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Fixtures\Publishing\OtherPluginFixtureSource;
use Tests\Fixtures\Publishing\PluginSkillFixtureSource;
use Tests\Fixtures\Publishing\ProjectSkillFixtureSource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentFileGatherer::class)]
final class AgentFileGathererTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;

    public function test_the_sources_together_look_the_agent_up_once(): void
    {
        $agent = $this->agentActor();
        $gatherer = $this->app->make(AgentFileGatherer::class);

        $queries = $this->queriesOn('agents', fn (): array => $gatherer->filesFor(PublicationRequest::of($agent)));
        $lookUps = array_filter($queries, static fn (string $sql): bool => str_contains($sql, '"actor_id" = ? limit 1'));

        $this->assertCount(1, $lookUps);
    }

    public function test_an_agent_gets_the_journals_text_once_as_agents_md(): void
    {
        $actor = $this->actor();

        $files = $this->app->make(AgentFileGatherer::class)->filesFor(PublicationRequest::of($actor));
        $destinations = array_map(static fn ($file): string => $file->destination()->key(), $files);

        $this->assertSame(['driver_home/AGENTS.md'], $destinations);
        $this->assertNotSame('', $files[0]->contents());
    }

    public function test_a_yielding_file_gives_way_to_another_of_the_same_destination_in_other_capitals(): void
    {
        $journal = $this->createStub(Journal::class);

        $journal->method('extensions')->willReturn(new ClassSelection([
            new JournalClass(PluginSkillFixtureSource::class, 'plugins'),
            new JournalClass(ProjectSkillFixtureSource::class, 'skills'),
            new JournalClass(OtherPluginFixtureSource::class, 'plugins'),
        ]));

        $files = new AgentFileGatherer($journal, new CurrentWalk())->filesFor(PublicationRequest::of($this->actor()));
        $texts = array_map(static fn ($file): string => $file->contents(), $files);

        $this->assertSame(['project text', 'other text'], $texts);
    }

    public function test_a_path_that_leaves_its_folder_or_names_a_private_file_is_refused(): void
    {
        foreach ([
            '/etc/passwd',
            '../AGENTS.md',
            'skills/.git/config',
            '.journal/key',
            'a//b',
            '.credentials.json',
        ] as $path) {
            $this->assertThrows(
                static fn () => PublicationPath::of(PublicationRoot::DriverHome, $path),
                PublicationRefused::class,
            );
        }

        $this->assertSame('driver_home/skills/review/SKILL.md', PublicationPath::of(PublicationRoot::DriverHome, 'skills/review/SKILL.md')->key());
    }
}
