<?php

declare(strict_types=1);

namespace Tests\Fixtures\RecordIdentities;

use App\Deprecated\Bus\Command;

/**
 * A command that names its target by a key and an ID instead of one typed identity.
 *
 * @extends Command<void>
 */
final readonly class SplitTargetCommand extends Command
{
    public function __construct(public string $targetKey, public string $targetId) {}
}
