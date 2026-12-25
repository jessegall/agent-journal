<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An older chat that can be limited to the repository of its project.
 */
#[TypeScript]
final class LimitedChatData extends JournalData
{
    /**
     * @param  string  $key  the id of the chat
     * @param  string  $name
     * @param  Option<string>  $project  none for a chat without a project
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly Option $project,
    ) {}
}
