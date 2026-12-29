<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Commands;

use Domain\Tags\Commands\UntagTypes\UntagTypesCommand;
use Domain\Tags\Tests\Support\SeedsTags;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UntagTypesCommand::class)]
final class UntagTypesTest extends EngineTestCase
{
    use SeedsTags;

    public function test_only_records_of_those_types_lose_their_tags(): void
    {
        $this->actor();

        $record = $this->bookmarkReference();

        $this->tag('stock', $record);

        $this->dispatch(new UntagTypesCommand(['task']));

        $this->assertCount(1, $this->tagIdsOf($record));

        $this->dispatch(new UntagTypesCommand(['bookmark']));

        $this->assertSame([], $this->tagIdsOf($record));
    }
}
