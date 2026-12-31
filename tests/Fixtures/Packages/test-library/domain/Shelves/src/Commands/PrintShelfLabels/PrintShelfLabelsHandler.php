<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Shelves\Commands\PrintShelfLabels;

use Acme\TestLibrary\Shelves\Jobs\FetchShelfLabel;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Generator;

/**
 * Has the sheet of the labels downloaded.
 */
#[Handles(PrintShelfLabelsCommand::class)]
final readonly class PrintShelfLabelsHandler extends CommandHandler
{
    /**
     * Has the sheet downloaded once the command is done.
     */
    public function handle(): Generator
    {
        yield new FetchShelfLabel();
    }
}
