<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CommentOnDocument;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use Domain\Comments\Policies\CommentPolicy;
use Domain\Documents\DocumentCommand;

/**
 * @extends DocumentCommand<string>
 */
#[HandledBy(CommentOnDocumentHandler::class)]
#[Authorize(CommentPolicy::class, AccessType::Create)]
final readonly class CommentOnDocumentCommand extends DocumentCommand
{
    public function __construct(public string $documentId, public string $body) {}
}
