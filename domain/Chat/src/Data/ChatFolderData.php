<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A folder on a machine of the user where a new chat can start without a command.
 */
#[TypeScript]
final class ChatFolderData extends JournalData
{
    /**
     * @param  string  $id  what the form sends to choose it
     * @param  string  $project  the id of the project linked there
     * @param  string  $name  the name of that project
     * @param  Option<string>  $path
     * @param  Option<string>  $argument  the path as a command in a terminal takes it
     * @param  Option<string>  $machine  what the user calls the machine
     * @param  string  $machineKey  the same for each folder of one machine
     * @param  bool  $isOnline  whether a program of the journal on that machine asked lately
     * @param  list<string>  $skipsPermissionsWith  the keys of the providers whose new chat there asks no permission
     */
    public function __construct(
        public readonly string $id,
        public readonly string $project,
        public readonly string $name,
        public readonly Option $path,
        public readonly Option $argument,
        public readonly Option $machine,
        public readonly string $machineKey,
        public readonly bool $isOnline,
        public readonly array $skipsPermissionsWith,
    ) {}
}
