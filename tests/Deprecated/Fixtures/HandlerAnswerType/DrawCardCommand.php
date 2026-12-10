<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerAnswerType;

use App\Deprecated\Bus\Command;

/**
 * @extends Command<string>
 */
final readonly class DrawCardCommand extends Command {}
