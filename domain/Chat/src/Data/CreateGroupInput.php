<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Deprecated\Data\Attributes\Rules\TextList;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A new group chat: its title and the users it starts with.
 *
 * @deprecated
 */
#[TypeScript]
final class CreateGroupInput extends Data
{
    /**
     * @param  list<string>  $userIds
     */
    public function __construct(
        #[Regex('/\\S/'), Max(120)]
        public readonly string $title,
        #[Present, Max(99), TextList]
        public readonly array $userIds,
    ) {}
}
