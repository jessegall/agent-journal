<?php

declare(strict_types=1);

namespace Domain\Artifacts\Contracts;

use App\Engine\Domains\ById;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\Paginated;
use Domain\Artifacts;
use Domain\Artifacts\ArtifactFilters;
use Domain\Artifacts\ArtifactLinkFilters;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The artifacts as other domains use them.
 */
#[Scoped]
#[Bind(Artifacts\ArtifactsApi::class)]
interface ArtifactsApi extends DomainApi
{
    /**
     * The artifacts the filters keep, in the format given.
     *
     * @template TResult of Collection<string, mixed>|LengthAwarePaginator<int, mixed>|array<array-key, string>
     *
     * @param  ArtifactFilters  $filters
     * @param  ResultFormat<TResult>  $format
     * @return ($format is ById ? Collection<string, covariant ArtifactContract> : ($format is Paginated ? LengthAwarePaginator<int, covariant ArtifactContract> : TResult))
     */
    public function findArtifacts(
        ArtifactFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array;

    /**
     * The links the filters keep, each as the id of its artifact, in the format given.
     *
     * @template TResult of Collection<string, mixed>|LengthAwarePaginator<int, mixed>|array<array-key, string>
     *
     * @param  ArtifactLinkFilters  $filters
     * @param  ResultFormat<TResult>  $format
     * @return ($format is ById ? Collection<string, string> : ($format is Paginated ? LengthAwarePaginator<int, string> : TResult))
     */
    public function findLinks(
        ArtifactLinkFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array;

    /**
     * Ends the links shown through the tunnel, whose address is left.
     */
    public function endTunnelLinks(): void;

    /**
     * Pauses the links shown through the tunnel until its address is there again.
     */
    public function pauseTunnelLinks(): void;
}
