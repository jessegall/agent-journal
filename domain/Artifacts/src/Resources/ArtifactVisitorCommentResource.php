<?php

declare(strict_types=1);

namespace Domain\Artifacts\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;

/**
 * What a visitor of the link of an artifact wrote.
 */
#[Generated('resource-shapes')]
final class ArtifactVisitorCommentResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $artifactId
     * @param  int  $version
     * @param  string  $name
     * @param  string  $body
     * @param  Option<Carbon>  $noticedAt
     * @param  Option<Carbon>  $handledAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $artifactId,
        public readonly int $version,
        public readonly string $name,
        public readonly string $body,
        public readonly Option $noticedAt,
        public readonly Option $handledAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
