<?php

declare(strict_types=1);

namespace Tests\Deprecated\Middleware;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\CommandCall;
use App\Deprecated\Bus\Middleware\LinkCreatedRecord;
use App\Deprecated\Records\Models\Link;
use App\Deprecated\Shell\Enums\ShellCommandGroup;
use App\Deprecated\Shell\Models\ShellCommandClassification;
use Tests\Fixtures\Modules\DispatchFixture\Commands\ReadDispatchResult\ReadDispatchResultCommand;
use Tests\Fixtures\Modules\DispatchFixture\Commands\RunChildDispatch\RunChildDispatchCommand;
use Tests\Deprecated\Support\Bus\UsesRecordWrites;
use Tests\Deprecated\Support\Entries\Attributes\TestsMiddleware;
use Tests\Deprecated\TestCase;

#[TestsMiddleware(LinkCreatedRecord::class)]
final class LinkCreatedRecordTest extends TestCase
{
    use UsesRecordWrites;

    public function test_it_links_each_pair_of_records_created_in_one_command(): void
    {
        $this->journal->owner();
        $project = $this->journal->createProject('Work');

        $this->writeInsideCommand(function () use ($project): void {
            $first = $this->classify('First', $project);
            $second = $this->classify('Second', $project);
            $this->classify('Third', $project);
            Link::createForModels($second, $first);
        });

        $this->journal->asOwner(new ReadDispatchResultCommand('work'));

        $this->assertDatabaseCount('shell_command_classifications', 3);
        $this->assertDatabaseCount('links', 3);
    }

    public function test_it_links_a_child_commands_record_to_its_parents_record_once(): void
    {
        $this->journal->owner();
        $project = $this->journal->createProject('Work');
        $created = [];

        $this->writeInsideCommand(function (CommandCall $call) use ($project, &$created): void {
            $created[] = $this->classify($call->command() instanceof RunChildDispatchCommand ? 'Parent' : 'Child', $project);
        });

        $this->journal->asOwner(new RunChildDispatchCommand('work'));

        $this->assertDatabaseHas('links', [
            'source_type' => ShellCommandClassification::linkType(),
            'source_id' => $created[0]->id,
            'target_type' => ShellCommandClassification::linkType(),
            'target_id' => $created[1]->id,
        ]);
        $this->assertDatabaseCount('links', 1);
    }

    public function test_it_skips_an_updated_record_and_records_in_different_projects(): void
    {
        $this->journal->owner();
        $shop = $this->journal->createProject('Shop');
        $studio = $this->journal->createProject('Studio');
        $original = $this->classify('original', $shop);
        $actor = ActorReference::of($this->journal->ownerUser());

        $this->writeInsideCommand(function () use ($original, $shop, $studio, $actor): void {
            $original->moveTo(ShellCommandGroup::Script, $actor);
            $this->classify('Shop', $shop);
            $this->classify('Studio', $studio);
        });

        $this->journal->asOwner(new ReadDispatchResultCommand('work'));

        $this->assertDatabaseHas('shell_command_classifications', [
            'id' => $original->id,
            'group' => ShellCommandGroup::Script->value,
        ]);
        $this->assertDatabaseCount('shell_command_classifications', 3);
        $this->assertDatabaseCount('links', 0);
    }
}
