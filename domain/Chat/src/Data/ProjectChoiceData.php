<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\CreationOptionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One project to start in: its option, and the folders of it an agent can work in, the first free one by default.
 */
#[TypeScript]
final class ProjectChoiceData extends JournalData
{
    /**
     * @param  CreationOptionData  $option
     * @param  Option<string>  $startCommand  the line that starts the work from a terminal in its folder on the user's
     *                                        machine; none for a project it starts in here
     * @param  list<CreationOptionData>  $folders  the folders an agent can work in, each with its line or why it is taken
     */
    public function __construct(
        public readonly CreationOptionData $option,
        public readonly Option $startCommand,
        #[DataCollectionOf(CreationOptionData::class)]
        public readonly array $folders = [],
    ) {}

    /**
     * A project the work starts in here, in one of the folders.
     *
     * @param  CreationOptionData  $option
     * @param  list<CreationOptionData>  $folders
     * @return self
     */
    public static function withFolders(CreationOptionData $option, array $folders): self
    {
        return new self($option, new None(), $folders);
    }

    /**
     * A way to connect a project, which opens its own page.
     */
    public static function connecting(CreationOptionData $option): self
    {
        return new self($option, new None());
    }

    /**
     * A project the work starts in from a terminal in its folder on the user's machine, with the line that starts it.
     */
    public static function withStartCommand(CreationOptionData $option, string $startCommand): self
    {
        return new self($option, new Some($startCommand));
    }

    /**
     * Whether the work starts in the project, rather than at the page the choice opens.
     */
    public function isProject(): bool
    {
        return $this->option->href->isEmpty();
    }
}
