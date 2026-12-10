<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Log\Dtos;

use App\Deprecated\Http\Models\RequestLogEntry;
use App\Deprecated\Http\Pages\ListPage\Contracts\Filter;
use App\Deprecated\Http\Requests\Log\Data\RequestLogPageInput;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Dto;

/**
 * What a read of the request log keeps: a status class (2 for 2xx and so on), a method, a text in the path or route
 * name, an actor type, and only the requests slower than the slow mark; each left out keeps every request.
 *
 * @implements Filter<Builder<RequestLogEntry>>
 *
 * @deprecated
 */
final class RequestLogFilter extends Dto implements Filter
{
    /**
     * A request slower than this many milliseconds is slow.
     */
    public const int SLOW_MS = 1000;

    #[Computed]
    public int|null $statusClass {
        get => $this->input->statusClass;
    }

    #[Computed]
    public string|null $method {
        get => self::method($this->input);
    }

    #[Computed]
    public string|null $search {
        get => self::search($this->input);
    }

    #[Computed]
    public string|null $actorType {
        get => $this->input->actorType;
    }

    #[Computed]
    public bool $isSlowOnly {
        get => $this->input->isSlowOnly;
    }

    public function __construct(
        #[Hidden]
        public readonly RequestLogPageInput $input,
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
        return new self($input);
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
        if (self::hasNoSearch($input)) {
            return null;
        }

        return trim($input->search);
    }

    private static function hasNoSearch(RequestLogPageInput $input): bool
    {
        return $input->search === null || trim($input->search) === '';
    }
}
