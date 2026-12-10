<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;

/**
 * One page of a list: its number, its size and the name of its page value in the request.
 *
 * @deprecated
 */
final readonly class RecordPage
{
    public const int SIZE = 25;

    public function __construct(
        public int $number = 1,
        public int $size = self::SIZE,
        public string $name = 'page',
    ) {}

    /**
     * The page the request asks for under the page value's name.
     */
    public static function fromRequest(Request $request): self
    {
        $number = $request->integer('page', 1);

        return new self($number);
    }

    /**
     * The page of the query's records, never past its last page.
     *
     * @template M of Model
     *
     * @param  Builder<M>  $ordered
     * @return LengthAwarePaginator<int, M>
     */
    public function read(Builder $ordered): LengthAwarePaginator
    {
        $total = $ordered->toBase()->getCountForPagination();
        $number = $this->numberWithin($total);

        return $ordered->paginate($this->size, pageName: $this->name, page: $number, total: $total);
    }

    /**
     * The page of records already read, never past its last page.
     *
     * @template M of Model
     *
     * @param  Collection<int, M>  $found
     * @return LengthAwarePaginator<int, M>
     */
    public function slice(Collection $found): LengthAwarePaginator
    {
        $number = $this->numberWithin($found->count());
        $records = $found->forPage($number, $this->size)->values();

        $options = [
            'pageName' => $this->name,
            'path' => Paginator::resolveCurrentPath(),
        ];

        return new LengthAwarePaginator($records, $found->count(), $this->size, $number, $options);
    }

    private function numberWithin(int $total): int
    {
        $last = max(1, (int) ceil($total / $this->size));

        return min($last, max(1, $this->number));
    }
}
