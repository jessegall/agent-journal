<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Hooks;

use App\Deprecated\Access\StateEvents\StateEventScope;
use App\Agents\States\Delivery\StateEventDelivery;
use App\Deprecated\Bus\EventUnitLifecycle;
use App\Deprecated\Bus\ListenerRegistry;
use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\StackTransaction;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\Fixtures\Contracts\RaisingRecord;
use Tests\Fixtures\Contracts\RecordRenamed;
use Tests\Fixtures\Modules\Notes\Events\NotePublished;
use Tests\Fixtures\Modules\Notes\Events\NoteRemoved;
use Tests\Fixtures\Modules\Notes\WriteNoteState;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RegistersNoteStates;
use Tests\Deprecated\Support\Seeding\StateHandle;
use Tests\Deprecated\Support\TestActorFactory;
use Tests\Deprecated\TestCase;

/**
 * A bridged fact raised inside a stack sibling's admission keeps that sibling's audience until it is released after
 * the single commit; a fact raised with no admission has none, and a rollback reaches no listener.
 */
#[TestsMachinery(StateEventDelivery::class)]
final class StateEventDeliveryBridgeReleaseTest extends TestCase
{
    use CommitsHookRecords;
    use RegistersNoteStates;

    private const array TABLES = [];

    /**
     * Each rename received, as its name and the session it was delivered to.
     *
     * @var list<array{string, string}>
     */
    private array $received = [];

    protected static function bootedDomains(): array
    {
        return DomainRegistry::installedClasses(dirname(__DIR__, 3));
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('raising_rows');
        Schema::create('raising_rows', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        $this->app->instance(ListenerRegistry::class, new ListenerRegistry());
        $scope = $this->app->make(StateEventScope::class);
        $dispatcher = $this->app->make(Dispatcher::class);
        $dispatcher->listen(RecordRenamed::class, StateEventDelivery::LISTENER);
        $dispatcher->listen(RecordRenamed::class, function (RecordRenamed $renamed) use ($scope): void {
            $audience = $scope->currentDispatch()->get()->audience;
            $target = $audience->isEmpty() ? 'no audience' : $audience->get()->targets[0]->sessionId;
            $this->received[] = [$renamed->name, $target];
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('raising_rows');

        parent::tearDown();
    }

    public function test_each_siblings_fact_reaches_its_audience_after_the_single_commit(): void
    {
        [$first, $second] = [TestActorFactory::stack(1, 10), TestActorFactory::stack(2, 20)];
        [$firstRecord, $secondRecord] = [$this->raisingRecord(), $this->raisingRecord()];
        $receivedBeforeCommit = [];

        $siblings = function () use ($first, $second, $firstRecord, $secondRecord, &$receivedBeforeCommit): void {
            $this->renameAs($first, $firstRecord, 'first');
            $this->renameAs($second, $secondRecord, 'second');
            $receivedBeforeCommit = $this->received;
        };

        $this->app->make(StackTransaction::class)->run($siblings);

        $this->assertSame([], $receivedBeforeCommit);
        $this->assertSame([['first', $first->sessionId], ['second', $second->sessionId]], $this->received);
    }

    public function test_a_fact_reaches_the_frame_whose_behaviour_alone_subscribes(): void
    {
        $this->providerWithNotes()->boot();
        $this->journal->owner()->agent('Writer');
        $state = new WriteNoteState();
        $state->watchRemovals();
        $removed = new NoteRemoved((string) Str::ulid());

        $published = 0;
        $this->app->make(Dispatcher::class)->listen(NotePublished::class, function () use (&$published): void {
            $published++;
        });

        $this->journal->pushState('Writer', $state)->stateOn('Writer', $state, fn (StateHandle $frame) => $frame
            ->event($removed, fn (StateAssert $assert) => $assert
                ->where('removedNotes', 1)
                ->where('watchesRemovals', false)));

        self::assertSame(1, $published);
    }

    private function renameAs(StackTarget $target, RaisingRecord $record, string $name): void
    {
        $this->journal->actAsAgentId($target->agentId);
        $scope = $this->app->make(StateEventScope::class);
        $scope->admit([$target], fn () => $this->within(fn () => $record->rename($name)));
    }

    private function within(callable $work): void
    {
        $database = $this->app->make(ConnectionInterface::class);
        $this->app->make(EventUnitLifecycle::class)->within($database, $work(...));
    }

    private function raisingRecord(): RaisingRecord
    {
        $raisingRecord = new RaisingRecord();
        $raisingRecord->name = 'start';
        $raisingRecord->save();

        return $raisingRecord;
    }
}
