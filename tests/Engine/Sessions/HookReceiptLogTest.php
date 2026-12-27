<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Dto\HookReceipt;
use App\Engine\Sessions\Dto\HookRequest;
use App\Engine\Sessions\HookReceiptLog;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(HookReceiptLog::class)]
final class HookReceiptLogTest extends EngineTestCase
{
    public function test_an_answer_is_kept_while_another_process_holds_the_row_of_the_run(): void
    {
        // The transaction of the test holds the row, as it wrote it and has not committed.
        $run = $this->dispatch(
            new CreateDriverRunCommand($this->actor()->actorId(), 'chat', DriverRun::hashOf('a-token'), StreamJsonDriver::class),
        );

        $database = $this->secondConnection();
        $receipts = new HookReceiptLog($database, $this->app->make(Encrypter::class));

        $database->beginTransaction();

        $database->statement("SET LOCAL lock_timeout = '50ms'");

        self::keepIn($receipts, $run->id);

        $this->assertSame(1, $database->table('hook_receipts')->where('run_id', $run->id)->count());

        $database->rollBack();
    }

    public function test_the_answers_of_a_run_that_is_gone_are_deleted_after_an_hour(): void
    {
        $receipts = $this->app->make(HookReceiptLog::class);

        self::keepIn($receipts, (string) Str::ulid());

        $receipts->deleteOld();

        $this->assertSame(1, DB::table('hook_receipts')->count());

        $this->travel(61)->minutes();
        $receipts->deleteOld();

        $this->assertSame(0, DB::table('hook_receipts')->count());
    }

    /**
     * Keeps the answer to one hook of the run.
     */
    private static function keepIn(HookReceiptLog $receipts, string $runId): void
    {
        $receipt = new HookReceipt((string) Str::ulid(), HookResponse::neutral());

        $receipts->keep($runId, HookRequest::of('tmp.call-1', 'the prompt'), $receipt);
    }

    /**
     * A connection of its own to the same database, as another process has.
     */
    private function secondConnection(): Connection
    {
        $databases = $this->app->make(DatabaseManager::class);
        $config = [
            ...$databases->connection()->getConfig(),
            'name' => 'another-process',
        ];

        $second = $databases->build($config);

        $this->beforeApplicationDestroyed(static fn () => $second->disconnect());

        return $second;
    }
}
