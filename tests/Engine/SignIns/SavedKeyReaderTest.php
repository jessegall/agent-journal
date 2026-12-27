<?php

declare(strict_types=1);

namespace Tests\Engine\SignIns;

use App\Engine\Domains\ClassSelection;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\SignIns\SavedKeyReader;
use Tests\Engine\Fixtures\HouseKeySource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SavedKeyReader::class)]
final class SavedKeyReaderTest extends EngineTestCase
{
    public function test_a_key_is_found_for_its_owner_where_the_journal_keeps_it(): void
    {
        $keys = $this->readerOf(new JournalClass(HouseKeySource::class, 'houses'));

        $this->assertSame('components/HousePicker', $keys->picker()->get()->path);
        $this->assertSame('House', $keys->linkTo(HouseKeySource::TOKEN, HouseKeySource::OWNER)->get()->name);
        $this->assertSame('key-of-the-house', $keys->valueOf(HouseKeySource::TOKEN, HouseKeySource::OWNER)->get());

        $this->assertTrue($keys->linkTo(HouseKeySource::TOKEN, 'someone else')->isEmpty());
        $this->assertTrue($keys->valueOf(HouseKeySource::TOKEN, 'someone else')->isEmpty());
    }

    public function test_a_journal_that_keeps_no_keys_offers_none_to_choose(): void
    {
        $keys = $this->readerOf();

        $this->assertTrue($keys->picker()->isEmpty());
        $this->assertTrue($keys->valueOf(HouseKeySource::TOKEN, HouseKeySource::OWNER)->isEmpty());
    }

    /**
     * A reader of a journal with these extensions.
     */
    private function readerOf(JournalClass ...$extensions): SavedKeyReader
    {
        $journal = $this->createStub(Journal::class);
        $journal->method('extensions')->willReturn(new ClassSelection(array_values($extensions)));

        return new SavedKeyReader($journal);
    }
}
