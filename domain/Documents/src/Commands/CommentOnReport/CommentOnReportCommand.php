<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CommentOnReport;

use Domain\Documents\DocumentCommand;

/**
 * @extends DocumentCommand<string>
 *
 * @deprecated
 */
final readonly class CommentOnReportCommand extends DocumentCommand
{
    public function __construct(public string $reportId, public string $body) {}
}
