<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandHandlerPairs;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;

final readonly class StockShelfCommand extends Command {}

final readonly class LabelShelfCommand extends Command {}

#[Handles(StockShelfCommand::class)]
final readonly class LabelShelfHandler extends CommandHandler {}
