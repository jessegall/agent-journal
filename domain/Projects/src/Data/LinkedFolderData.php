<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The folder the command linked, while its chat has not opened yet: the step's title and a line for the folder and the
 * chat.
 */
#[TypeScript]
final class LinkedFolderData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $name  the project's name, that of its folder
     * @param  string  $line  where the folder is
     * @param  string  $chatName
     * @param  string  $chatLine
     * @param  list<ProgramInstallerData>  $installers  how to get a program, once the machine said it has none
     */
    public function __construct(
        public readonly string $title,
        public readonly string $name,
        public readonly string $line,
        public readonly string $chatName,
        public readonly string $chatLine,
        #[DataCollectionOf(ProgramInstallerData::class)]
        public readonly array $installers = [],
    ) {}
}
