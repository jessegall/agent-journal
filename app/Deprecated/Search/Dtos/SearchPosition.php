<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Dtos;

use App\Deprecated\Search\Exceptions\SearchRestartRequired;
use Spatie\LaravelData\Dto;

/**
 * One retained position of a search as a resume reads it: the private state the next page starts from and, when
 * this position was already resumed, the page it produced and the handle of its successor, to replay unchanged.
 *
 * @deprecated
 */
final class SearchPosition extends Dto
{
    public function __construct(
        public readonly string $handle,
        public readonly string $state,
        public readonly string|null $page = null,
        public readonly string|null $successor = null,
    ) {}

    public function wasResumed(): bool
    {
        return $this->page !== null && $this->successor !== null;
    }

    /**
     * The page this position produced when it was resumed before; a position never resumed has none to replay.
     *
     * @throws SearchRestartRequired
     */
    public function replayedPage(): string
    {
        if ($this->page === null) {
            throw SearchRestartRequired::expired();
        }

        return $this->page;
    }
}
