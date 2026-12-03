<?php

declare(strict_types=1);

namespace App\Http\View\Projects;

use App\Projects\Models\HostMachineFolder;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a project linked from another computer lives, as its reader shows it: the computer, the folder's path there,
 * and what the journal does with it.
 */
#[TypeScript]
final class LinkedFolderSection extends Data
{
    public const string LINE = 'The files stay on that computer. Agents work in this folder through terminal chats '
        .'there; the journal does not read its files.';

    public function __construct(
        public readonly string $hostMachineName,
        public readonly string $path,
        public readonly string $line,
    ) {}

    public static function fromHostMachineFolder(HostMachineFolder $folder): self
    {
        return new self($folder->host_machine_name, $folder->path, self::LINE);
    }
}
