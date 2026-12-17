<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The item that starts a chat in a folder on the user's machine that is no project yet: choosing it makes a project
 * waiting on its folder, whose command links the folder and starts the chat there.
 */
#[TypeScript]
final class LocalProjectStartData extends JournalData
{
    /**
     * @param  CreationOptionData  $option  the item in the list of projects
     * @param  string  $createHref  where choosing it posts, to make the project that waits on its folder
     * @param  Option<string>  $command  the command that links the folder and starts the chat; none before the project
     *                                   is made
     * @param  string  $commandLine  what to do with the command
     */
    public function __construct(
        public readonly CreationOptionData $option,
        public readonly string $createHref,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $command,
        public readonly string $commandLine,
    ) {}
}
