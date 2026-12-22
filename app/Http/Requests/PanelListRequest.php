<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;

/**
 * The read of a list in a panel: it says in a header how many pages of each group the panel shows.
 */
#[Scoped]
final class PanelListRequest extends FormRequest
{
    /**
     * The header that holds the number of pages by the key of the group, as JSON.
     */
    public const string PAGE_COUNTS = 'Journal-Panel-List-Pages';

    /**
     * How many pages of the group the panel shows, the first alone when the read names no more.
     */
    public function pageCountOf(string $group): int
    {
        return max(1, (int) $this->pageCounts()->get($group));
    }

    /**
     * The header holds nothing to validate: a group it does not name shows its first page.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The number of pages by the key of the group.
     *
     * @return Collection<array-key, mixed>
     */
    private function pageCounts(): Collection
    {
        $header = Option::fromValue($this->header(self::PAGE_COUNTS));
        $counts = $header->map(static fn (string $json): mixed => json_decode($json, true));

        return new Collection($counts->getOrElse([]));
    }
}
