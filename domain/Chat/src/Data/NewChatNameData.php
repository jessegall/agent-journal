<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The name a new chat gets from the project it starts in, numbered when the viewer already has a chat of that name.
 */
#[TypeScript]
final class NewChatNameData extends JournalData
{
    /**
     * @param  string  $name
     * @param  Option<string>  $note  why the name has a number; none when it has none
     * @param  Option<string>  $project  the project's value in the form; none for no project
     */
    public function __construct(
        public readonly string $name,
        public readonly Option $note = new None(),
        public readonly Option $project = new None(),
    ) {}
}
