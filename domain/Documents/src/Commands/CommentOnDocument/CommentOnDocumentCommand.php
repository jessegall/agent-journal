<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CommentOnDocument;

use Domain\Documents\DocumentCommand;

/**
 * @extends DocumentCommand<string>
 *
 * @deprecated
 */
final readonly class CommentOnDocumentCommand extends DocumentCommand
{
    public function __construct(public string $documentId, public string $body) {}
}
