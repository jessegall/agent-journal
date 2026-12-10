<?php

declare(strict_types=1);

namespace Tests\Deprecated\Middleware;

use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Exceptions\EventUnitRefused;
use App\Deprecated\Bus\Middleware\RecordRefusalReceipt;
use App\Deprecated\Bus\RequestKey;
use App\Deprecated\Mcp\Exceptions\OperationUnavailable;
use App\Deprecated\Mcp\Support\OperationResolver;
use App\Deprecated\Shell\Enums\ReceiptStatus;
use App\Deprecated\Shell\Exceptions\RefusalReplayed;
use Tests\Fixtures\Agents\TestStart;
use Tests\Fixtures\Modules\Notes\Commands\IgnoreFailedNote\IgnoreFailedNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\RefuseNote\RefuseNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\WriteNote\WriteNoteCommand;
use Tests\Fixtures\Modules\Notes\Exceptions\NoteRefused;
use Tests\Deprecated\Support\Bus\RunsModuleCommands;
use Tests\Deprecated\Support\Entries\Attributes\TestsMiddleware;
use Tests\Deprecated\TestCase;

/**
 * An outermost keyed write of an agent session that is refused keeps its refusal once its transaction rolled back, so
 * a retry under the key gets the same refusal; a failure that is no refusal keeps nothing and the key stays free.
 */
#[TestsMiddleware(RecordRefusalReceipt::class)]
final class RecordRefusalReceiptTest extends TestCase
{
    use RunsModuleCommands;

    /**
     * The keyed writes commit their receipts and the signed start its rows, emptied around each test.
     */
    private const array TABLES = ['shell_receipts', 'session_tokens', 'agent_sessions', 'agents'];

    private const string KEY = '01JD8X0G9M3QZ6V4K2RECEIPT1';

    private TestStart $start;

    protected function setUp(): void
    {
        parent::setUp();

        $this->installCommandModules();
        $this->start = $this->journal->signedStart('Main agent');
        $this->journal->actAsAgentIds($this->start->agent->id, $this->start->session->id);
        $this->app->make(RequestKey::class)->set(self::KEY);
    }

    public function test_a_refused_write_keeps_its_refusal_and_a_retry_gets_the_same_one(): void
    {
        $bus = $this->app->make(CommandBus::class);

        try {
            $bus->run(new RefuseNoteCommand('refused'));
            $this->fail('The write was not refused.');
        } catch (NoteRefused $refusal) {
            $message = $refusal->getMessage();
        }

        $this->assertThrows(fn () => $bus->run(new RefuseNoteCommand('refused')), RefusalReplayed::class, $message);
        $this->assertSame(
            ReceiptStatus::Refused,
            OperationResolver::of(self::KEY)->resolve()->status,
        );
        $this->assertSame(0, $this->recordCount());
    }

    public function test_a_rolled_back_write_leaves_no_receipt_so_the_key_is_safe_to_retry(): void
    {
        $bus = $this->app->make(CommandBus::class);

        $this->assertThrows(
            fn () => $bus->run(new IgnoreFailedNoteCommand('rolled back')),
            EventUnitRefused::class,
        );

        $this->assertThrows(
            fn () => OperationResolver::of(self::KEY)->resolve(),
            OperationUnavailable::class,
        );
        $id = $bus->run(new WriteNoteCommand('retried'))->get();
        $this->assertSame('retried', $this->recordText($id));
    }
}
