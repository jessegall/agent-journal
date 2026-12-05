<?php

declare(strict_types=1);

namespace App\Http\Requests\Log\Dtos;

use App\Http\Models\RequestLogEntry;
use App\Http\Pages\ListPage\Contracts\Filter;
use App\Http\Requests\Log\Data\RequestLogPageInput;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\Dto;

/**
 * What a read of the request log keeps: a status class (2 for 2xx and so on), a method, a text in the path or route
 * name, an actor type, and only the requests slower than the slow mark; each left out keeps every request.
 *
 * @implements Filter<Builder<RequestLogEntry>>
 */
final class RequestLogFilter extends Dto implements Filter
{
    /**
     * A request slower than this many milliseconds is slow.
     */
    public const int SLOW_MS = 1000;

    public function __construct(
        public readonly int|null $statusClass,
        public readonly string|null $method,
        public readonly string|null $search,
        public readonly string|null $actorType,
        public readonly bool $isSlowOnly,
    ) {}

    /**
     * @param  Builder<RequestLogEntry>  $query
     */
    public function filter(object $query): void
    {
        $query->matching($this);
    }

    public static function of(RequestLogPageInput $input): self
    {
        $method = self::method($input);
        $search = self::search($input);

        return new self(
            $input->statusClass,
            $method,
            $search,
            $input->actorType,
            $input->isSlowOnly,
        );
    }

    private static function method(RequestLogPageInput $input): string|null
    {
        if ($input->method === null) {
            return null;
        }

        return strtoupper($input->method);
    }

    private static function search(RequestLogPageInput $input): string|null
    {
        if ($input->search === null || trim($input->search) === '') {
            return null;
        }

        return trim($input->search);
    }
}
