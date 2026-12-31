<?php

declare(strict_types=1);

namespace Domain\Machines\Contracts;

use App\Engine\Options\Option;
use Domain\Machines\Support\ConnectionService;
use Illuminate\Container\Attributes\Bind;

/**
 * The programs on machines that read one folder for the journal, as the connection service holds them.
 */
#[Bind(ConnectionService::class)]
interface FolderConnections
{
    /**
     * Lets the program with the key in for the folder, once and for a short while; whether the service did.
     */
    public function expectFolder(string $folderId, #[\SensitiveParameter] string $key): bool;

    /**
     * What the program of the folder answers; none while none is connected.
     *
     * @param  string  $folderId
     * @param  array<string, string>  $question
     * @return Option<string>
     */
    public function askFolder(string $folderId, array $question): Option;
}
