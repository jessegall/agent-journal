<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The name a new chat gets from the project it starts in, numbered when the viewer already has a chat of that name.
 */
#[TypeScript]
final class NewChatNameData extends JournalData
{
    /**
     * Why the name has a number: the viewer already has a chat of the plain name; none when it has no number.
     *
     * @var Option<string>
     */
    #[Computed]
    public Option $note {
        get => Option::when($this->name !== $this->plainName, fn (): string => __('chat.new_chat_name.taken', [
            'name' => $this->plainName,
        ]));
    }

    /**
     * @param  string  $name
     * @param  string  $plainName  the name without its number
     * @param  Option<string>  $project  the project's value in the form; none for no project
     */
    public function __construct(
        public readonly string $name,
        #[Hidden]
        public readonly string $plainName,
        public readonly Option $project,
    ) {}
}
