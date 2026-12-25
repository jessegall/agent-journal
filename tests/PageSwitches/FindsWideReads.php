<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use App\Engine\Records\Attributes\PlacedIn;
use App\Engine\Records\RecordReference;
use App\Engine\Records\RecordTypeRegistry;
use App\Engine\Reflection\Reflector;
use Symfony\Component\Finder\Finder;

/**
 * Finds the live data of a page about one record that is read again for the events of every other record of its kind.
 */
trait FindsWideReads
{
    /**
     * The parts of the list beside a record, which show every record.
     */
    private const array LIST_PARTS = ['results', 'frame', 'landing', 'sections', 'messageExtensions'];

    /**
     * What hears of too much, as the page itself names it: the data, the event and the record it could keep to.
     *
     * @param  array<string, mixed>  $page
     * @param  array<string, string>  $recordIds  the id of each record in the address, by the address up to it
     * @return list<string>
     */
    private function wideReadsOf(array $page, array $recordIds): array
    {
        $places = $this->placesOf($recordIds);
        $wide = [];

        foreach (array_diff_key($page['liveProps'] ?? [], array_flip(self::LIST_PARTS)) as $name => $live) {
            foreach (array_merge(...array_column($live['listeners'], 'events')) as $event) {
                foreach ($places as $place) {
                    if ($this->canKeepTo($event, $place)) {
                        $wide[] = "{$name} hears every {$event} and not only that of its {$place->type}";
                    }
                }
            }
        }

        return array_values(array_unique($wide));
    }

    /**
     * The records in the address, for the parts that are named after a type of record.
     *
     * @param  array<string, string>  $recordIds
     * @return list<RecordReference>
     */
    private function placesOf(array $recordIds): array
    {
        $types = $this->app->make(RecordTypeRegistry::class);
        $places = [];

        foreach ($recordIds as $address => $id) {
            preg_match('/\{(\w+)\}$/', $address, $part);

            if ($types->findClassOf($part[1])->isDefined()) {
                $places[] = new RecordReference($part[1], $id);
            }
        }

        return $places;
    }

    /**
     * Whether the page hears the event wherever it happens, while it is also sent for the record alone.
     */
    private function canKeepTo(string $event, RecordReference $place): bool
    {
        $group = self::placedGroups()[ltrim($event, '.')] ?? null;

        return $group !== null && array_any(
            [...Reflector::of($group)->attributes(PlacedIn::class)],
            static fn (PlacedIn $placedIn): bool => is_string($placedIn->model) && $placedIn->canHold($place),
        );
    }

    /**
     * Every group of events that names the record it happens in, by its name.
     *
     * @return array<string, class-string>
     */
    private static function placedGroups(): array
    {
        static $groups = [];

        if ($groups !== []) {
            return $groups;
        }

        $root = dirname(__DIR__, 2);
        $files = Finder::create()->files()->in(["{$root}/app", "{$root}/domain"])->name('*Event.php')->contains('#[PlacedIn(');

        foreach ($files as $file) {
            preg_match('/^namespace (.+);$/m', $file->getContents(), $namespace);

            $groups[$file->getBasename('.php')] = "{$namespace[1]}\\{$file->getBasename('.php')}";
        }

        return $groups;
    }
}
