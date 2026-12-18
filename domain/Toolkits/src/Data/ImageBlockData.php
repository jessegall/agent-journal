<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\ReaderStateData;
use Domain\Toolkits\Data\Builders\ImageBlockDataBuilder;
use Domain\Toolkits\Dto\EntryTree;
use Domain\Toolkits\Http\Filters\ToolkitListFilter;
use Domain\Toolkits\Models\ToolkitEntry;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A toolkit on an image: its commands, a note on what it holds or shares, and where its installing is.
 */
#[Buildable]
#[TypeScript]
final class ImageBlockData extends JournalData
{
    use ImageBlockDataBuilder;

    /**
     * @param  string  $key
     * @param  int  $version
     * @param  string  $name
     * @param  list<ImageCommandData>  $commands
     * @param  bool  $isClashing  whether the note says which command clashes
     * @param  bool  $isBusy
     * @param  ReaderStateData|Optional  $mark  such as Installing or fd left out
     * @param  int|Optional  $newerVersion  the version the toolkit has now, when that is a later one
     * @param  Option<string>  $href  none for a toolkit without a page of its own
     * @param  Option<string>  $note  none when there is nothing to say
     */
    public function __construct(
        public readonly string $key,
        public readonly int $version,
        public readonly string $name,
        #[DataCollectionOf(ImageCommandData::class)]
        public readonly array $commands,
        public readonly bool $isClashing = false,
        public readonly bool $isBusy = false,
        public readonly ReaderStateData|Optional $mark = new Optional(),
        public readonly int|Optional $newerVersion = new Optional(),
        public readonly Option $href = new None(),
        public readonly Option $note = new None(),
    ) {}

    /**
     * The toolkit of the list as a block that opens its page.
     */
    public static function ofEntry(ToolkitEntry $entry, EntryTree $tree): self
    {
        $href = new Some(ToolkitListFilter::addressOf($entry));

        return self::plain($entry->frozen(), $tree, $href);
    }

    /**
     * The toolkit with its commands alone, before anything is known of the image it goes on.
     *
     * @param  FrozenEntryData  $toolkit
     * @param  EntryTree  $tree
     * @param  Option<string>  $href
     * @return self
     */
    public static function plain(FrozenEntryData $toolkit, EntryTree $tree, Option $href = new None()): self
    {
        $names = $tree->commandsUnder($toolkit);
        $commands = array_values(ImageCommandData::collect($names));

        return new self($toolkit->reference->key, $toolkit->reference->version, $toolkit->name, $commands, href: $href);
    }
}
