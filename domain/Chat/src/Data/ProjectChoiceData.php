<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\CreationOptionData;
use App\Http\Menus\Data\MenuReferenceData;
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
     * @param  Option<string>  $terminalCommand  the line that opens the journal in its folder on the user's machine; none
     *                                           for a project without such a folder
     * @param  list<CreationOptionData>  $folders  the folders an agent can work in, each with its line or why it is taken
     * @param  Option<string>  $createHref  where a name alone makes a project this way; none for any other choice
     * @param  Option<int>  $nameLimit  the most characters that name holds; none for any other choice
     * @param  Option<MenuReferenceData>  $menu  what can be added this way at once, read when its menu opens
     */
    public function __construct(
        public readonly CreationOptionData $option,
        public readonly Option $startCommand,
        #[DataCollectionOf(CreationOptionData::class)]
        public readonly array $folders = [],
        public readonly Option $createHref = new None(),
        public readonly Option $nameLimit = new None(),
        public readonly Option $menu = new None(),
        public readonly Option $terminalCommand = new None(),
    ) {}

    /**
     * A project the work starts in here, in one of the folders.
     *
     * @param  CreationOptionData  $option
     * @param  list<CreationOptionData>  $folders
     * @param  Option<string>  $terminalCommand
     * @return self
     */
    public static function withFolders(
        CreationOptionData $option,
        array $folders,
        Option $terminalCommand = new None(),
    ): self {
        return new self($option, new None(), $folders, terminalCommand: $terminalCommand);
    }

    /**
     * A way to add a project, with its dialog, and where a name alone adds it when nothing else is needed.
     *
     * @param  CreationOptionData  $option
     * @param  Option<string>  $createHref
     * @param  int  $nameLimit  the most characters that name holds
     * @param  Option<MenuReferenceData>  $menu
     * @return self
     */
    public static function connecting(
        CreationOptionData $option,
        Option $createHref,
        int $nameLimit,
        Option $menu = new None(),
    ): self {
        $limit = $createHref->map(static fn (): int => $nameLimit);

        return new self($option, new None(), createHref: $createHref, nameLimit: $limit, menu: $menu);
    }

    /**
     * A project the work starts in from a terminal in its folder on the user's machine, with the line that starts it.
     */
    public static function withStartCommand(CreationOptionData $option, string $startCommand): self
    {
        return new self($option, new Some($startCommand), terminalCommand: new Some($startCommand));
    }
}
