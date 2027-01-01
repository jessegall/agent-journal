<?php

declare(strict_types=1);

namespace Tests\Engine\Records;

use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\Commands\ShareRecord\ShareRecordCommand;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\GoneRecordCleaner;
use App\Engine\Records\Models\Link;
use App\Engine\Records\Models\RecordShare;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsRowsRead;
use Tests\Support\EngineTestCase;

#[TestSubject(GoneRecordCleaner::class)]
final class GoneRecordCleanerTest extends EngineTestCase
{
    use CountsRowsRead;
    use SeedsInbox;

    private const string PROJECT = '01kgonerecordproject000000';

    #[WritesRecords('more links than a test has time to create by command')]
    public function test_types_named_at_reads_types_instead_of_every_link(): void
    {
        DB::statement("insert into record_links (id, actor_id, source_type, source_id, target_type, target_id)
            select lpad(n::text, 26, '0'), 'actor', 'document', lpad(n::text, 26, '0'),
                'unknown', lpad(n::text, 26, '0') from generate_series(1, 20000) as n");
        DB::statement('analyze record_links');
        $read = [];
        DB::listen(static function (QueryExecuted $query) use (&$read): void {
            $read[] = [$query->sql, $query->bindings];
        });

        $types = Link::typesNamedAt('source');
        DB::getEventDispatcher()->forget(QueryExecuted::class);

        $this->assertSame(['document'], $types);
        $this->assertCount(1, $read);
        $this->assertLessThan(20, $this->rowsReadBy($read[0][0], $read[0][1]));
    }

    public function test_what_names_a_deleted_record_goes_and_what_names_living_ones_stays(): void
    {
        $actor = $this->actor();

        [$first, $second, $gone] = [$this->document(), $this->document(), $this->document()];

        $this->asActor($actor, function () use ($first, $second, $gone): void {
            $this->dispatch(new CreateLinkCommand($first, $second));
            $this->dispatch(new CreateLinkCommand($first, $gone));
            $this->dispatch(new CreateLinkCommand($gone, $second));
            $this->dispatch(new ShareRecordCommand($first, Audience::ofProject(self::PROJECT)));
            $this->dispatch(new ShareRecordCommand($gone, Audience::ofProject(self::PROJECT)));
        });

        $this->dispatch(new DeleteDocumentCommand(substr($gone, strlen('document:'))));
        $this->app->make(GoneRecordCleaner::class)();

        $this->assertSame($second, Link::query()->sole()->target()->toText());
        $this->assertSame($first, RecordShare::query()->sole()->record()->toText());
    }

    public function test_a_link_to_a_deleted_message_goes_though_a_message_is_part_of_its_chat(): void
    {
        $actor = $this->actor();
        $inboxId = $this->openInbox('Talk', [$actor])->id;
        $document = $this->document();
        $inboxes = $this->app->make(InboxesApi::class);

        [$kept, $gone] = $this->asActor($actor, static fn (): array => [
            $inboxes->send($inboxId, 'Stays')->id,
            $inboxes->send($inboxId, 'Goes')->id,
        ]);

        $this->asActor($actor, function () use ($document, $inboxId, $kept, $gone): void {
            $this->dispatch(new CreateLinkCommand($document, "message:{$kept}"));
            $this->dispatch(new CreateLinkCommand($document, "message:{$gone}"));
            $this->dispatch(new DeleteMessageCommand($inboxId, $gone));
        });

        $this->app->make(GoneRecordCleaner::class)();

        $this->assertSame("message:{$kept}", Link::query()->sole()->target()->toText());
    }

    /**
     * A new document, as a reference in text.
     */
    private function document(): string
    {
        $data = CreateDocumentData::new(title: 'Stock list', body: 'Counted.');

        return 'document:'.$this->dispatch(new CreateDocumentCommand($data))->id;
    }
}
