<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Data\PanelItemData;
use App\Http\Requests\PanelListRequest;
use App\Http\Support\PanelListEntry;
use App\Http\Support\PanelListReader;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PanelListReader::class)]
final class PanelListReaderTest extends EngineTestCase
{
    /**
     * @param  int  $shown  how many items the panel shows already
     * @param  int  $read
     */
    #[TestWith([0, 10])]
    #[TestWith([4, 10])]
    #[TestWith([17, 17])]
    #[TestWith([500, 100])]
    public function test_a_read_brings_back_as_many_items_as_the_panel_shows_and_counts_the_others(
        int $shown,
        int $read,
    ): void {
        $request = new PanelListRequest();
        $counts = [PanelItemData::UNGROUPED => $shown];

        $request->headers->set(PanelListRequest::SHOWN_COUNTS, json_encode($counts, JSON_THROW_ON_ERROR));

        $entries = array_map(static fn (int $number) => new PanelListEntry("row-{$number}", [$number]), range(1, 120));
        $asked = [];

        $list = new PanelListReader($request)->listOf($entries, static function (array $keys) use (&$asked): array {
            $asked = $keys;

            return [];
        });

        $this->assertCount($read, $asked);
        $this->assertSame([PanelItemData::UNGROUPED => 120 - $read], $list->olderCounts);
    }
}
