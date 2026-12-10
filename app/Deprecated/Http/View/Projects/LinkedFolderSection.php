<?php

declare(strict_types=1);

namespace App\Deprecated\Http\View\Projects;

use App\Deprecated\Projects\Models\HostMachineFolder;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a project linked from another machine lives, as its reader shows it: the machine, the folder's path there,
 * and what the journal does with it.
 *
 * @deprecated
 */
#[TypeScript]
final class LinkedFolderSection extends Data
{
    public const string LINE = 'The files stay on that machine. Agents work in this folder from a terminal session there.';

    public function __construct(
        public readonly string $hostMachineName,
        public readonly string $path,
        public readonly string $line,
    ) {}

    public static function fromHostMachineFolder(HostMachineFolder $folder): self
    {
        $folderResource = $folder->asResource();

        return new self($folderResource->hostMachineName, $folderResource->path, self::LINE);
    }
}
