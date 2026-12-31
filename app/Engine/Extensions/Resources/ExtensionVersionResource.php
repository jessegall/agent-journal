<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;

/**
 * A version of an extension, as it is sent out.
 */
#[Generated('resource-shapes')]
final class ExtensionVersionResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $extensionId
     * @param  Option<string>  $approvedByActorId
     * @param  Option<string>  $readAccountId
     * @param  Option<string>  $readActorId
     * @param  string  $commit
     * @param  string  $version
     * @param  Option<string>  $madeFor
     * @param  string  $digest
     * @param  ExtensionFacts  $facts
     * @param  list<array{type: string, about: (string | null)}>  $refusals
     * @param  Option<Carbon>  $approvedAt
     * @param  Option<Carbon>  $usedAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $followedBranch
     * @param  Option<ExtensionResource>  $extension
     */
    public function __construct(
        public readonly string $id,
        public readonly string $extensionId,
        public readonly Option $approvedByActorId,
        public readonly Option $readAccountId,
        public readonly Option $readActorId,
        public readonly string $commit,
        public readonly string $version,
        public readonly Option $madeFor,
        public readonly string $digest,
        public readonly ExtensionFacts $facts,
        public readonly array $refusals,
        public readonly Option $approvedAt,
        public readonly Option $usedAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $followedBranch,
        #[RelatedResourceOf(Extension::class)]
        public readonly Option $extension,
    ) {}
}
