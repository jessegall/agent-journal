<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Http\Requests\PanelListRequest;

/**
 * Reads the list of a panel again as an open page does: with how many pages of each group it shows and the items it
 * holds.
 */
trait ReadsPanelLists
{
    use SwitchesPages;

    /**
     * The list a live read brings to the page, whose items merge with those the page holds.
     *
     * @param  string  $address
     * @param  string  $list  the name of the prop
     * @param  list<array<string, mixed>>  $held  of an item given twice the last counts
     * @param  array<string, int>  $pageCounts
     * @return array{items: list<array<string, mixed>>, keys: list<string>, olderCounts: array<string, int>}
     */
    protected function readListAgain(string $address, string $list, array $held = [], array $pageCounts = []): array
    {
        $page = $this->openWhole($address);

        return $this->readListOf($page, $address, $list, $held, $pageCounts);
    }

    /**
     * The list a live read brings to the page that is open.
     *
     * @param  array<string, mixed>  $page
     * @param  string  $address
     * @param  string  $list
     * @param  list<array<string, mixed>>  $held
     * @param  array<string, int>  $pageCounts
     * @return array{items: list<array<string, mixed>>, keys: list<string>, olderCounts: array<string, int>}
     */
    protected function readListOf(array $page, string $address, string $list, array $held, array $pageCounts): array
    {
        $versions = array_column($held, 'version', 'key');

        $this->withHeaders([
            PanelListRequest::PAGE_COUNTS => json_encode($pageCounts, JSON_THROW_ON_ERROR),
            PanelListRequest::HELD_VERSIONS => json_encode($versions, JSON_THROW_ON_ERROR),
        ]);

        $read = $this->reload($page, $list, $address)->assertOk()->json();

        $this->assertSame(["{$list}.items"], $read['mergeProps']);
        $this->assertSame(["{$list}.items.key"], $read['matchPropsOn']);

        return data_get($read['props'], $list);
    }
}
