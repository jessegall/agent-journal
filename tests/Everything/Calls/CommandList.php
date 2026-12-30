<?php

declare(strict_types=1);

namespace Tests\Everything\Calls;

use App\Engine\Domains\Contracts\Journal;
use App\Http\Actions\PageCommandAccess;
use Illuminate\Contracts\Foundation\Application;
use Tests\Support\Extensions\WalkedExtension;

/**
 * Every command a page of the journal may run, as the journal lists them.
 */
final class CommandList
{
    /**
     * The commands, each by its short name.
     *
     * @return iterable<string, array{class-string}>
     */
    public static function all(): iterable
    {
        foreach (self::of(ListedJournal::app()) as $command) {
            yield class_basename($command) => [$command];
        }
    }

    /**
     * Those commands of the application, in the order of their names.
     *
     * @param  Application  $app
     * @return list<class-string>
     */
    public static function of(Application $app): array
    {
        $access = $app->make(PageCommandAccess::class);

        $commands = array_filter(
            array_column($app->make(Journal::class)->commands()->all(), 'name'),
            $access->isForPages(...),
        );

        $walked = array_values(array_filter($commands, WalkedExtension::includes(...)));

        sort($walked);

        return $walked;
    }
}
