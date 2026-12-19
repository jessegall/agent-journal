<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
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

    /**
     * The first of the name, the name 2, the name 3 and so on that is not taken, in the project or in none.
     *
     * @param  string  $plainName
     * @param  list<string>  $taken
     * @param  Option<string>  $project
     * @return self
     */
    public static function firstFree(string $plainName, array $taken, Option $project = new None()): self
    {
        $name = $plainName;

        for ($number = 2; in_array($name, $taken, true); $number++) {
            $name = "{$plainName} {$number}";
        }

        return self::from([
            'name' => $name,
            'plainName' => $plainName,
            'project' => $project,
        ]);
    }
}
