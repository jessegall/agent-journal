<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordReference;
use App\Http\Data\RecordReaderData;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use App\Http\Pages\Contracts\ReaderExtension;
use App\Http\Pages\Contracts\ReaderExtensionProvider;
use Illuminate\Contracts\Container\Container;

/**
 * Gives a record's reader the record's menu, then what every enabled domain adds to all readers.
 */
final readonly class ReaderDecorator
{
    public function __construct(
        private DomainRegistry $domains,
        private Container $container,
        private ContextMenuRegistry $menus,
        private CurrentActor $current,
    ) {}

    /**
     * The record's reader with its menu, then every domain's part, in the order the domains are enabled.
     */
    public function applyTo(RecordReaderData $reader, RootModel $record): RecordReaderData
    {
        $reference = RecordReference::of($record);
        $mark = RecordMenu::markOf($record);

        $request = MenuRequest::of(RecordMenu::KEY, $reference->toText(), $this->current->actor());

        $menu = $this->menus->withExtensions(RecordMenu::ofRecord($record), $request);
        $added = $reader->withContextMenu($mark, $menu)->withTextBlocksOf($reference->toText());

        foreach ($this->extensions() as $extension) {
            $added = $extension->addTo($added, $reference);
        }

        return $added;
    }

    /**
     * The event groups that change what the enabled domains add to the record's reader.
     *
     * @param  RootModel  $record
     * @return list<class-string<BusMessage>>
     */
    public function invalidatedBy(RootModel $record): array
    {
        $reference = RecordReference::of($record);
        $groups = [];

        foreach ($this->extensions() as $extension) {
            array_push($groups, ...$extension->invalidatedBy($reference));
        }

        $unique = array_unique($groups);

        return array_values($unique);
    }

    /**
     * Every part the enabled domains add to readers.
     *
     * @return list<ReaderExtension>
     */
    private function extensions(): array
    {
        $classes = $this->domains->classesOf(ReaderExtensionProvider::class, self::extensionsOf(...));

        return array_map($this->container->make(...), $classes);
    }

    /**
     * The reader extensions the domain offers.
     *
     * @param  ReaderExtensionProvider  $domain
     * @return list<class-string<ReaderExtension>>
     */
    private static function extensionsOf(ReaderExtensionProvider $domain): array
    {
        return $domain->readerExtensions();
    }
}
