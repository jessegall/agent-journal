<?php

declare(strict_types=1);

namespace Tools\PageReloads;

use App\Engine\Domains\Contracts\Journal;
use App\Http\AppContext\AppContextData;
use App\Http\Pages\PageObject;
use App\Http\Screens\CardObject;
use App\Http\Screens\PageRouteReader;
use Illuminate\Console\Command;
use Inertia\LiveProp;
use ReflectionClass;
use ReflectionProperty;

/**
 * Prints every page with its live pieces and the events that have each read again, so a piece that is read too often
 * stands out.
 */
final class PageReloadTree extends Command
{
    /**
     * {@inheritDoc}
     */
    protected $signature = 'pages:reloads {page? : A part of the name of the pages to print}';

    /**
     * {@inheritDoc}
     */
    protected $description = 'Print the live pieces of every page with the events that reload them';

    /**
     * How many pages have the same piece before it is printed once for all of them.
     */
    private const int SHARED_BY = 3;

    /**
     * Prints the tree: "here" for an event that only counts in the record of the page, "everywhere" for any other. What
     * several pages share stands at the end, once.
     */
    public function handle(Journal $journal, PageRouteReader $routes, ReloadEventReader $reader): int
    {
        $pages = [
            ...$journal->pages()->implementing(PageObject::class)->names(),
            ...$journal->pages()->implementing(CardObject::class)->names(),
        ];

        $chosen = array_filter($pages, fn (string $page): bool => str_contains($page, (string) $this->argument('page')));
        $trees = ['Every page' => $this->piecesOf(AppContextData::class, $reader)];

        foreach (array_unique($chosen) as $page) {
            $name = new ReflectionClass($page)->getShortName().'  '.$routes->routeOf($page)->path;
            $trees[$name] = $this->piecesOf($page, $reader);
        }

        $counts = array_count_values(array_merge(...array_values(array_map(array_values(...), $trees))));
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

        return self::SUCCESS;
    }

    /**
     * Each live piece of the page as lines: its name and the events below it.
     *
     * @param  class-string  $page
     * @param  ReloadEventReader  $reader
     * @return list<string>
     */
    private function piecesOf(string $page, ReloadEventReader $reader): array
    {
        $class = new ReflectionClass($page);
        $pieces = [];

        foreach (array_filter($class->getProperties(), self::isLive(...)) as $piece) {
            $events = array_map(
                static fn (ReloadEvent $event): string => $event->name.($event->isPlaced ? '  here' : '  everywhere'),
                array_values($reader->eventsOf($class, $piece)),
            );

            $pieces[] = implode("\n", [$piece->getName(), ...($events === [] ? ['no event in the code'] : $events)]);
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

        $this->line('');
    }

    /**
     * Whether the piece is read again by itself when something happens.
     */
    private static function isLive(ReflectionProperty $property): bool
    {
        return str_contains((string) $property->getType(), LiveProp::class);
    }
}
