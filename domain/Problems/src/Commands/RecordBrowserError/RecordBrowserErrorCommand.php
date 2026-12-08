<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\RecordBrowserError;

use App\Bus\Attributes\HandledBy;
use Domain\Problems\Data\ProblemSubject;
use Domain\Problems\Dtos\BrowserError;
use Domain\Problems\ProblemCommand;

/**
 * Records one error from the owner's browser on its problem, opening the problem the first time; only recording the
 * browser's errors runs it.
 *
 * @extends ProblemCommand<null>
 */
#[HandledBy(RecordBrowserErrorHandler::class)]
final readonly class RecordBrowserErrorCommand extends ProblemCommand
{
    public function __construct(public BrowserError $error) {}

    /**
     * The problem the error is.
     */
    public function subject(): ProblemSubject
    {
        return $this->error->subject();
    }
}
