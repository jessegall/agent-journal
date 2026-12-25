<?php

declare(strict_types=1);

namespace Tests\Engine\Records;

use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\Commands\ShareRecord\ShareRecordCommand;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\GoneRecordCleaner;
use App\Engine\Records\Models\Link;
use App\Engine\Records\Models\RecordShare;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(GoneRecordCleaner::class)]
final class GoneRecordCleanerTest extends EngineTestCase
{
    private const string PROJECT = '01kgonerecordproject000000';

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

    /**
     * A new document, as a reference in text.
     */
    private function document(): string
    {
        $data = CreateDocumentData::new(title: 'Stock list', body: 'Counted.');

        return 'document:'.$this->dispatch(new CreateDocumentCommand($data))->id;
    }
}
