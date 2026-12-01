<?php

declare(strict_types=1);

namespace Tests\Machinery\Bus;

use App\Accounts\Enums\CommandEntry;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Commands\CheckDriverBuild\CheckDriverBuildHandler;
use App\Bus\Answers\ChildCommand;
use App\Bus\Answers\ChildCommands;
use App\Bus\Exceptions\DroppedAnswerOrigin;
use App\Bus\Exceptions\TrustedChildInvalid;
use App\Bus\TrustedChildren;
use App\Bus\Values\TrustedChild;
use App\Bus\Values\TrustedChildEdge;
use App\CoreCommands;
use App\Engine\Enums\CommandOriginStatus;
use App\Hosts\Commands\OpenHostProcess\OpenHostProcessCommand;
use App\Support\ActorReference;
use App\Support\CommandRegistry;
use Tests\Fixtures\Modules\Notes\Commands\AuditNote\AuditNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\WriteNote\WriteNoteCommand;
use Tests\Fixtures\Modules\Notes\Exceptions\NoteWorkFailed;
use Tests\Support\Bus\RunsModuleCommands;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\TestIds;
use Tests\TestCase;

/**
 * A child command keeps the scopes it was declared under: it runs as its declaring actor even when another actor is
 * in place, and leaves that actor in place after, also when it fails; an audited pair runs from its trusted entry,
 * and the audited edges are refused at boot when one repeats, names no command or declares another entry.
 */
#[TestsMachinery(ChildCommand::class)]
final class ChildCommandTest extends TestCase
{
    use RunsModuleCommands;

    private const string PRODUCER = 'Tests\\Producer::handle';

    private const array TABLES = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->installCommandModules();
    }

    public function test_a_child_runs_as_its_declaring_actor_and_the_next_one_sees_the_original_actor(): void
    {
        $this->journal->actAsUserId(TestIds::of(1));
        $declarer = $this->app->make(CurrentActor::class)->actor();
        $seen = [];
        $child = $this->children()->declareGuarded(new WriteNoteCommand('declared'), function () use (&$seen) {
            $seen[] = $this->app->make(CurrentActor::class)->actor();

            return CommandOriginStatus::Eligible;
        });

        $this->journal->actAsUserId(TestIds::of(2));
        $sibling = $this->app->make(CurrentActor::class)->actor();
        $child->execute();

        $this->assertTrue($seen[0]->isSameAs($declarer));
        $this->assertTrue($this->app->make(CurrentActor::class)->actor()->isSameAs($sibling));
    }

    public function test_a_failed_child_leaves_its_declaring_scopes_behind(): void
    {
        $this->journal->actAsUserId(TestIds::of(1));
        $child = $this->children()->declare(self::PRODUCER, new AuditNoteCommand('fails', fails: true));
        $this->journal->actAsUserId(TestIds::of(2));
        $sibling = $this->app->make(CurrentActor::class)->actor();

        $this->assertThrows(fn () => $child->execute(), NoteWorkFailed::class);

        $this->assertTrue($this->app->make(CurrentActor::class)->actor()->isSameAs($sibling));
    }

    public function test_a_dropped_origin_ends_the_child_with_nothing_written(): void
    {
        $this->journal->actAsUserId(TestIds::of(1));
        $child = $this->children()->declareGuarded(new WriteNoteCommand('stale'), fn () => CommandOriginStatus::Stale);

        $this->assertThrows(fn () => $child->execute(), DroppedAnswerOrigin::class);

        $this->assertSame(0, $this->rowCount());
    }

    public function test_the_audited_edges_check_and_name_their_entries(): void
    {
        $trusted = TrustedChildren::checked(CoreCommands::trustedChildren(), $this->registry());

        // Every edge is audited by hand when it is added, and this count is raised with it.
        $this->assertCount(16, CoreCommands::trustedChildren());
        $this->assertSame(
            CommandEntry::HostControl,
            $trusted->of(CheckDriverBuildHandler::class.'::handle', OpenHostProcessCommand::class)?->entry,
        );
        $this->assertNull($trusted->of(self::PRODUCER, OpenHostProcessCommand::class));
    }

    public function test_boot_refuses_a_repeated_edge_an_unknown_child_and_another_entry(): void
    {
        $edge = new TrustedChildEdge(
            self::PRODUCER,
            OpenHostProcessCommand::class,
            new TrustedChild(CommandEntry::HostControl, 'test'),
        );
        $unknown = new TrustedChildEdge(
            self::PRODUCER,
            ActorReference::class,
            new TrustedChild(CommandEntry::HostControl, 'test'),
        );
        $otherEntry = new TrustedChildEdge(
            self::PRODUCER,
            WriteNoteCommand::class,
            new TrustedChild(CommandEntry::HostControl, 'test'),
        );

        foreach ([[$edge, $edge], [$unknown], [$otherEntry]] as $edges) {
            $this->assertThrows(
                fn () => TrustedChildren::checked($edges, $this->registry()),
                TrustedChildInvalid::class,
            );
        }
    }

    private function children(): ChildCommands
    {
        return $this->app->make(ChildCommands::class);
    }

    private function registry(): CommandRegistry
    {
        return $this->app->make(CommandRegistry::class);
    }
}
