<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What an agent was given when its session started: the exact text of the hook reply, and the instruction file it had in
 * use when it has one.
 */
#[TypeScript]
final class SessionMarkData extends JournalData
{
    /**
     * @param  string  $hook
     * @param  Option<string>  $file  none for an agent that has no instruction file of its own
     */
    public function __construct(
        public readonly string $hook,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $file,
    ) {}
}
