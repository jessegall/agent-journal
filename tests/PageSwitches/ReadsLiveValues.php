<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use App\Engine\Reflection\Reflector;
use App\Http\AppContext\AppContextData;
use App\Http\Live\RecordsChanged;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\ResponseFactory;
use Tools\PageReloads\ListenerRecorder;

/**
 * Reads the live values of a page as a browser does, with the events each listens for.
 */
trait ReadsLiveValues
{
    /**
     * The names of the event groups raised since they were last looked at.
     *
     * @var list<string>
     */
    private array $raisedNames = [];

    /**
     * Where an event stands among the others, with deletions last.
     */
    private static function rankOf(string $event): int
    {
        return match (true) {
            str_starts_with($event, 'MachineRunEvent') => 0,
            str_starts_with($event, 'AgentDeletionEvent'), str_starts_with($event, 'BookPagesEvent@book_page') => 2,
            default => 1,
        };
    }

    /**
     * Notes the name of each group of events as it is broadcast to the pages.
     */
    private function listenForChanges(): void
    {
        $this->app->make(Dispatcher::class)->listen(RecordsChanged::class, function (RecordsChanged $change): void {
            $this->raisedNames[] = $change->group;
        });
    }

    /**
     * The page as a browser needs it to read its data again, with the events each value names; the data itself is not
     * read yet.
     *
     * @param  string  $address
     * @param  string  $url
     * @param  bool  $withFrame  whether what stands around every page is read too
     * @return array<string, mixed>
     */
    private function pageAt(string $address, string $url, bool $withFrame): array
    {
        $shown = [self::pagesByAddress()[$address]];

        if ($withFrame) {
            $shown[] = AppContextData::class;
        }

        $inertia = $this->app->make(ResponseFactory::class);
        $listeners = [];
        $version = '';

        foreach ($shown as $class) {
            $recorder = new ListenerRecorder($class);

            Inertia::swap($recorder);
            $this->reload(['version' => '', 'component' => ''], 'none', $url);

            $listeners = [...$listeners, ...$recorder->events->getOrElse([])];
            $version = $version === '' ? $recorder->getVersion() : $version;
        }

        $this->flushHeaders();
        Inertia::swap($inertia);

        return [
            'component' => $recorder->component->get(),
            'version' => $version,
            'url' => $url,
            'listeners' => $listeners,
        ];
    }

    /**
     * The data with the names, as a reload of the page gives it, with the events each listens for from then on: a
     * member who comes into a chat brings events of their own.
     *
     * @param  array<string, mixed>  $page
     * @param  list<string>  $names
     * @return array<string, array{mixed, mixed}>
     */
    private function valuesOf(array $page, array $names): array
    {
        $read = $this->reload($page, implode(',', $names), $page['url'])->assertOk()->json();

        return array_map(
            static fn (string $name): array => [data_get($read['props'], $name), $read['liveProps'][$name] ?? []],
            array_combine($names, $names),
        );
    }

    /**
     * Whether the value stands around every page, and is none of the page itself.
     */
    private static function isAroundPage(string $name, string $address): bool
    {
        return ! Reflector::of(self::pagesByAddress()[$address])->hasProperty(Str::before($name, '.'));
    }

    /**
     * Whether a page above this one in its address has the value too.
     */
    private static function isShownAbove(string $name, string $address): bool
    {
        $prop = Str::before($name, '.');

        return array_any(
            self::pagesByAddress(),
            static fn (string $page, string $other): bool => str_starts_with($address, "{$other}/")
                && Reflector::of($page)->hasProperty($prop),
        );
    }
}
