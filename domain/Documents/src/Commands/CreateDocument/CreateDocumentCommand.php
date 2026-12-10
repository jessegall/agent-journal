<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CreateDocument;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Data\Attributes\Rules\OneLine;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\ProjectTarget;
use App\Support\Data\RecordIdentity;
use Domain\Documents\Data\CreatedRecord;
use Domain\Documents\DocumentCommand;
use Domain\Documents\Policies\DocumentPolicy;

/**
 * Publishes a new document of a project, or Global, with its text as revision 1; the owner key is a project id or
 * the Global key.
 * The author is whoever runs the command; the command names no author.
 *
 * @extends DocumentCommand<CreatedRecord>
 */
#[Authorize(DocumentPolicy::class, AccessType::Create)]
final readonly class CreateDocumentCommand extends DocumentCommand implements ProjectTarget
{
    public const int MOST_LINKS = 50;

    /**
     * @param  list<RecordIdentity>  $relatedRecords  the records it is about, linked with it or not created at all
     */
    public function __construct(
        #[OneLine]
        public string $title,
        #[OneLine]
        public string $abstract,
        public string|null $body,
        public string $ownerKey,
        public array $relatedRecords = [],
        public string|null $uploadId = null,
    ) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::fromKey($this->ownerKey);
    }
}
