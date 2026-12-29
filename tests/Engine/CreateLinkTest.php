<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\Events\LinkCreated;
use App\Engine\Records\Exceptions\LinkRefused;
use App\Engine\Records\Models\Link;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateLinkCommand::class)]
final class CreateLinkTest extends EngineTestCase
{
    public function test_two_records_are_linked_once_either_way(): void
    {
        $authenticatedActorId = $this->actor()->actorId();

        $this->recordEvents();

        $link = $this->dispatch(new CreateLinkCommand('task:01JAAAAAAAAAAAAAAAAAAAAAAA', 'plan:01JBBBBBBBBBBBBBBBBBBBBBBB'));
        $again = new CreateLinkCommand('plan:01JBBBBBBBBBBBBBBBBBBBBBBB', 'task:01JAAAAAAAAAAAAAAAAAAAAAAA');

        $this->assertSame(['task', '01JAAAAAAAAAAAAAAAAAAAAAAA'], [$link->sourceType, $link->sourceId]);
        $this->assertRaised(LinkCreated::class);
        $this->assertThrows(fn () => $this->dispatch($again), LinkRefused::class);
    }

    public function test_a_record_is_not_linked_to_itself(): void
    {
        $this->actor();

        $command = new CreateLinkCommand('task:01JAAAAAAAAAAAAAAAAAAAAAAA', 'task:01JAAAAAAAAAAAAAAAAAAAAAAA');

        $this->assertThrows(fn () => $this->dispatch($command), LinkRefused::class);
        $this->assertDatabaseCount('record_links', 0);
    }

    public function test_keeping_an_existing_link_emits_no_second_creation(): void
    {
        $this->actor();
        $first = 'task:01JAAAAAAAAAAAAAAAAAAAAAAA';
        $second = 'plan:01JBBBBBBBBBBBBBBBBBBBBBBB';

        $this->recordEvents();

        $created = $this->dispatch(new CreateLinkCommand($first, $second, keepsExisting: true));
        $existing = $this->dispatch(new CreateLinkCommand($second, $first, keepsExisting: true));

        $this->assertSame($created->id, $existing->id);
        $this->assertDatabaseCount('record_links', 1);
        $this->assertRaisedTimes(LinkCreated::class, 1);
    }

    public function test_links_to_and_from_processes_keep_their_ends_on_upgrade(): void
    {
        $this->actor();
        $process = 'process:01JAAAAAAAAAAAAAAAAAAAAAAA';
        $task = 'task:01JBBBBBBBBBBBBBBBBBBBBBBB';
        $plan = 'plan:01JCCCCCCCCCCCCCCCCCCCCCCC';
        $from = $this->dispatch(new CreateLinkCommand($process, $task));
        $to = $this->dispatch(new CreateLinkCommand($plan, $process));

        $path = base_path('app/Engine/Records/migrations/2027_01_08_160200_rename_linked_process_references.php');
        $migration = require $path;
        $migration->down();
        $migration->up();

        $this->assertSame($process, Link::query()->findOrFail($from->id)->source()->toText());
        $this->assertSame($process, Link::query()->findOrFail($to->id)->target()->toText());
    }
}
