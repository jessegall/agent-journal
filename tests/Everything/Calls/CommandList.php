<?php

declare(strict_types=1);

namespace Tests\Everything\Calls;

use App\Engine\Domains\Contracts\Journal;
use App\Http\Actions\PageCommandAccess;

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
        $app = ListedJournal::app();

        $access = $app->make(PageCommandAccess::class);
        $commands = array_filter(
            array_column($app->make(Journal::class)->commands()->all(), 'name'),
            $access->isForPages(...),
        );

        sort($commands);

        foreach ($commands as $command) {
            yield class_basename($command) => [$command];
        }
    }
}
