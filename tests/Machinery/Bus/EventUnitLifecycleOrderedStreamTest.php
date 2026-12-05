<?php

declare(strict_types=1);

namespace Tests\Machinery\Bus;

use App\Bus\Dtos\TransactionOptions;
use App\Bus\Enums\TransactionIsolation;
use App\Bus\EventUnitLifecycle;
use App\Bus\ListenerRegistry;
use App\Bus\Results\ResultFrames;
use Generator;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\Fixtures\Contracts\RaisingRow;
use Tests\Fixtures\Contracts\RowRenamed;
use Tests\Fixtures\Contracts\StagesProgress;
use Tests\Fixtures\Contracts\StreamedRenameNoticed;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

/**
 * A handler's sends and the models' facts share one stream in the order they were made: L1, M, L2 and M1, L, M2 release
 * in those orders after the commit, an occurrence a transaction listener stages takes its place, and a rollback sends
 * none.
 */
#[TestsMachinery(EventUnitLifecycle::class)]
final class EventUnitLifecycleOrderedStreamTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = [];

    /**
     * Each released fact, as its class and the name it carries.
     *
     * @var list<array{class-string, string}>
     */
    private array $released = [];

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('raising_rows');
        Schema::create('raising_rows', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        $this->useRequired([]);
        $dispatcher = $this->app->make(Dispatcher::class);
        $dispatcher->listen(
            RowRenamed::class,
            fn (RowRenamed $renamed) => $this->released[] = [RowRenamed::class, $renamed->name],
        );
        $dispatcher->listen(
            StreamedRenameNoticed::class,
            fn (StreamedRenameNoticed $noticed) => $this->released[] = [StreamedRenameNoticed::class, $noticed->label],
        );
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('raising_rows');

        parent::tearDown();
    }

    public function test_streamed_migrated_streamed_releases_in_that_order(): void
    {
        $row = $this->row();

        $this->commit(function () use ($row): void {
            $this->stream('one');
            $row->rename('middle');
            $this->stream('two');
        });

        $this->assertSame([
            [StreamedRenameNoticed::class, 'one'],
            [RowRenamed::class, 'middle'],
            [StreamedRenameNoticed::class, 'two'],
        ], $this->released);
    }

    public function test_migrated_streamed_migrated_releases_in_that_order(): void
    {
        [$first, $second] = [$this->row(), $this->row()];

        $this->commit(function () use ($first, $second): void {
            $first->rename('one');
            $this->stream('middle');
            $second->rename('two');
        });

        $this->assertSame([
            [RowRenamed::class, 'one'],
            [StreamedRenameNoticed::class, 'middle'],
            [RowRenamed::class, 'two'],
        ], $this->released);
    }

    public function test_a_transaction_listeners_staged_occurrence_releases_after_the_commit_in_its_location(): void
    {
        $this->useRequired([RowRenamed::class => [StagesProgress::class.'@handle']]);
        [$first, $second] = [$this->row(), $this->row()];

        $this->commit(function () use ($first, $second): void {
            $first->rename('one');
            $second->rename('two');
        });

        $this->assertSame([
            [RowRenamed::class, 'one'],
            [RowRenamed::class, 'two'],
            [StreamedRenameNoticed::class, StagesProgress::progressOf('one')],
            [StreamedRenameNoticed::class, StagesProgress::progressOf('two')],
        ], $this->released);
    }

    public function test_the_fact_of_the_last_save_releases_after_the_commit(): void
    {
        $row = $this->row();

        $this->commit(fn () => $row->rename('last'));

        $this->assertSame([[RowRenamed::class, 'last']], $this->released);
    }

    public function test_a_rollback_releases_nothing(): void
    {
        $row = $this->row();

        $this->assertThrows(fn () => $this->commit(function () use ($row): void {
            $this->stream('lost');
            $row->rename('lost');

            throw new RuntimeException('the command failed');
        }), RuntimeException::class);

        $this->assertSame([], $this->released);
    }

    /**
     * @param  array<string, list<string>>  $required
     */
    private function useRequired(array $required): void
    {
        $this->app->instance(ListenerRegistry::class, new ListenerRegistry($required));
    }

    private function stream(string $label): void
    {
        $this->app->make(ResultFrames::class)->driveScoped(function () use ($label): Generator {
            yield new StreamedRenameNoticed($label)->afterCommit();
        });
    }

    private function row(): RaisingRow
    {
        $raisingRow = new RaisingRow();
        $raisingRow->name = 'start';
        $raisingRow->save();

        return $raisingRow;
    }

    private function commit(callable $work): void
    {
        $database = $this->app->make(ConnectionInterface::class);
        $this->app->make(EventUnitLifecycle::class)->run(
            $database,
            'the test',
            $work(...),
            TransactionOptions::isolated(TransactionIsolation::ReadCommitted),
        );
    }
}
