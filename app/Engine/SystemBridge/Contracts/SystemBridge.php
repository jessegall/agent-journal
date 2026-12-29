<?php

declare(strict_types=1);

namespace App\Engine\SystemBridge\Contracts;

use App\Engine;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Shows the folders of the user's machine that the installer shared with the journal: the folders in one folder, and
 * the folders whose names hold some words. Paths in and out are the machine's own paths.
 */
#[Scoped]
#[Bind(Engine\SystemBridge\SystemBridge::class)]
interface SystemBridge
{
    /**
     * Whether the installer shared a folder of the machine with the journal.
     */
    public function isOn(): bool;

    /**
     * Whether the bridge can be turned on at all: never for a journal on a server, which shares no machine of a user.
     */
    public function isOffered(): bool;

    /**
     * The shared folder, as the machine names it.
     */
    public function homeFolder(): string;

    /**
     * The folders in a folder, by their paths on the machine, in name order; hidden folders are left out.
     *
     * @param  string  $path
     * @return list<string>
     */
    public function foldersIn(string $path): array;

    /**
     * The folders under the shared folder whose names hold the words, by their paths on the machine.
     *
     * @param  string  $words
     * @return list<string>
     */
    public function search(string $words): array;
}
