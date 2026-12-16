<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\ReaderStateData;
use Domain\Toolkits\Dto\EntryTree;
use Domain\Toolkits\Http\Filters\ToolkitListFilter;
use Domain\Toolkits\Models\ToolkitEntry;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A toolkit on an image: its commands, a note on what it holds or shares, and where its installing is.
 */
#[TypeScript]
final class ImageBlockData extends JournalData
{
    /**
     * @param  string  $key
     * @param  int  $version
     * @param  string  $name
     * @param  string  $href
     * @param  list<ImageCommandData>  $commands
     * @param  string  $note  empty when there is nothing to say
     * @param  bool  $isClashing  whether the note says which command clashes
     * @param  bool  $isBusy
     * @param  ReaderStateData|Optional  $mark  such as Installing or fd left out
     * @param  int|Optional  $newerVersion  the version the toolkit has now, when that is a later one
     */
    public function __construct(
        public readonly string $key,
        public readonly int $version,
        public readonly string $name,
        public readonly string $href,
        #[DataCollectionOf(ImageCommandData::class)]
        public readonly array $commands,
        public readonly string $note = '',
        public readonly bool $isClashing = false,
        public readonly bool $isBusy = false,
        public readonly ReaderStateData|Optional $mark = new Optional(),
        public readonly int|Optional $newerVersion = new Optional(),
    ) {}

    /**
     * The toolkit of the list as a block that opens its page.
     */
    public static function ofEntry(ToolkitEntry $entry, EntryTree $tree): self
    {
        return self::plain($entry->frozen(), $tree, ToolkitListFilter::addressOf($entry));
    }

    /**
     * The toolkit with its commands alone, before anything is known of the image it goes on.
     */
    public static function plain(FrozenEntryData $toolkit, EntryTree $tree, string $href): self
    {
        $names = $tree->commandsUnder($toolkit);
        $commands = array_map(static fn (string $name): ImageCommandData => ImageCommandData::of($name), $names);

        return new self($toolkit->reference->key, $toolkit->reference->version, $toolkit->name, $href, $commands);
    }
}
