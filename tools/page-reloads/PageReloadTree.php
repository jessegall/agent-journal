<?php

declare(strict_types=1);

namespace Tools\PageReloads;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Data\JournalData;
use App\Engine\Domains\Contracts\Journal;
use App\Http\AppContext\AppContextData;
use App\Http\Pages\PageObject;
use App\Http\Screens\CardObject;
use App\Http\Screens\PageRouteReader;
use Illuminate\Console\Command;

/**
 * Prints every page with its live pieces and the events that have each read again, so a piece that is read too often
 * stands out.
 */
final class PageReloadTree extends Command
{
    /**
     * {@inheritDoc}
     */
    protected $signature = 'pages:reloads {page? : A part of the name of the pages to print}
        {--values : Print of each live piece whether its value travels in a broadcast, could, or is too big}';

    /**
     * {@inheritDoc}
     */
    protected $description = 'Print the live pieces of every page with the events that reload them';

    /**
     * How many pages have the same piece before it is printed once for all of them.
     */
    private const int SHARED_BY = 3;

    /**
     * What stands above the pages that were not read.
     */
    public const string UNREAD_TITLE = 'Not read, as the journal has no record to open them with';

    /**
     * The address at which what is around every page is read.
     */
    private const string HOME = '/settings/processes';

    /**
     * Prints the tree: for each event whether it counts in one record of the page or everywhere. What several pages share
     * stands at the end, once.
     */
    public function handle(Journal $journal, PageRouteReader $routes, SentPageReader $reader, JournalOwners $owners): int
    {
        $owner = $owners->first();

        if ($owner->isEmpty()) {
            $this->error('The journal has no user yet, and a page is read as its owner sees it.');

            return self::FAILURE;
        }

        if ($this->option('values')) {
            return $this->printValues($this->addressesOf($journal, $routes), $reader, $owner->get());
        }

        $trees = [];
        $unread = [];

        foreach ($this->addressesOf($journal, $routes) as $name => [$shown, $path]) {
            $events = $reader->eventsOf($shown, $path, $owner->get());

            if ($events->isEmpty()) {
                $unread[] = $name;
            }

            $trees[$name] = self::piecesOf($events->getOrElse([]));
        }

        $this->printTrees($trees);
        $this->printTree(self::UNREAD_TITLE, $unread);

        return self::SUCCESS;
    }

    /**
     * Prints of each page how its live pieces get their new value.
     *
     * @param  array<string, array{class-string<JournalData>, string}>  $addresses
     * @param  SentPageReader  $reader
     * @param  Actor  $viewer
     * @return int
     */
    private function printValues(array $addresses, SentPageReader $reader, Actor $viewer): int
    {
        foreach ($addresses as $name => [$shown, $path]) {
            $pieces = $reader->piecesOf($shown, $path, $viewer)->getOrElse([]);

            $this->printTree($name, array_map(static fn (LivePiece $piece): string => $piece->line(), $pieces));
        }

        return self::SUCCESS;
    }

    /**
     * What is read with the address it is read at, by its name: what is around every page, and each page and card whose name
     * holds the words the command was given.
     *
     * @return array<string, array{class-string<JournalData>, string}>
     */
    private function addressesOf(Journal $journal, PageRouteReader $routes): array
    {
        $shown = [
            ...$journal->pages()->implementing(PageObject::class)->names(),
            ...$journal->pages()->implementing(CardObject::class)->names(),
        ];

        $chosen = array_filter($shown, fn (string $class): bool => str_contains($class, (string) $this->argument('page')));
        $addresses = ['Every page' => [AppContextData::class, self::HOME]];

        foreach (array_unique($chosen) as $class) {
            $path = $routes->routeOf($class)->path;
            $isCard = is_subclass_of($class, CardObject::class);

            $addresses[class_basename($class)."  {$path}"] = [
                $class,
                $isCard ? $routes->parentRouteOf($class)->path : $path,
            ];
        }

        return $addresses;
    }

    /**
     * Prints the pieces of each page, and those several pages share once at the end.
     *
     * @param  array<string, list<string>>  $trees
     */
    private function printTrees(array $trees): void
    {
        $counts = array_count_values(array_merge(...array_values($trees)));
        $shared = array_filter($counts, static fn (int $count): bool => $count >= self::SHARED_BY);

        foreach ($trees as $name => $pieces) {
            $this->printTree($name, array_values(array_diff($pieces, array_keys($shared))));
        }

        $together = [];

        foreach (array_keys($shared) as $piece) {
            $having = array_keys(array_filter($trees, static fn (array $pieces): bool => in_array($piece, $pieces, true)));

            $together[implode(', ', $having)][] = $piece;
        }

        foreach ($together as $names => $pieces) {
            $this->printTree('Shared by '.$shared[$pieces[0]].' pages, such as '.strtok($names, ' '), $pieces);
        }
    }

    /**
     * Each live piece as lines: its name and the events below it.
     *
     * @param  array<string, list<string>>  $events  the names of the events of each piece
     * @return list<string>
     */
    private static function piecesOf(array $events): array
    {
        $pieces = [];

        foreach ($events as $name => $names) {
            $lines = array_map(static fn (string $event): string => new ReloadEvent($event)->line(), $names);

            $pieces[] = implode("\n", [$name, ...array_unique($lines)]);
        }

        return $pieces;
    }

    /**
     * Prints the pieces as branches below the name; nothing without pieces.
     *
     * @param  string  $name
     * @param  list<string>  $pieces
     * @return void
     */
    private function printTree(string $name, array $pieces): void
    {
        if ($pieces === []) {
            return;
        }

        $this->line($name);

        foreach ($pieces as $index => $piece) {
            $isLast = $index === count($pieces) - 1;
            $events = explode("\n", $piece);

            $this->line(($isLast ? '└── ' : '├── ').array_shift($events));

            foreach ($events as $place => $event) {
                $this->line(($isLast ? '    ' : '│   ').($place === count($events) - 1 ? '└── ' : '├── ').$event);
            }
        }

        $this->newLine();
    }
}
