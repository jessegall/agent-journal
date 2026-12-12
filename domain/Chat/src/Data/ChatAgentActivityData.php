<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What an agent started doing, as a chat's status line shows it: the program it runs and the arguments after it.
 */
#[TypeScript]
final class ChatAgentActivityData extends Data
{
    /**
     * @param  Option<string>  $arguments  none for a program run without arguments
     */
    public function __construct(
        public readonly string $key,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $program,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $arguments,
    ) {}
}
