<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Commands;

use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Domain\Tags\Commands\UntagRecords\UntagRecordsCommand;
use Domain\Tags\Data\UntagRecordsData;
use Domain\Tags\Tests\Support\SeedsTags;
use Illuminate\Support\Str;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UntagRecordsCommand::class)]
final class UntagRecordsTest extends EngineTestCase
{
    use SeedsTags;

    public function test_a_tag_nothing_has_any_more_does_not_show_and_its_name_brings_it_back(): void
    {
        $user = $this->actor();
        $task = $this->task();
        $document = $this->document();
        $tag = $this->tag('stock', $task, $document);

        $this->dispatch(new UntagRecordsCommand($tag->id, UntagRecordsData::new([$task])));

        $this->assertSame(['stock'], $this->namesFor($user));

        $this->dispatch(new DeleteDocumentCommand(Str::after($document, ':')));

        $this->assertSame([], $this->namesFor($user));
        $this->assertSame($tag->id, $this->tag('Stock', $task)->id);
        $this->assertSame(['stock'], $this->namesFor($user));
    }
}
