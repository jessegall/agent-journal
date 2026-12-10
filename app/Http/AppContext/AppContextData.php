<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use Spatie\LaravelData\Data;

/**
 * What every signed-in page receives beside its own props: the installation, the viewer, the shell's texts, the side
 * navigation, and the projects the viewer may choose from with the one chosen.
 */
final class AppContextData extends Data
{
    /**
     * @param  list<array<string, mixed>>  $drivers
     * @param  list<array<string, mixed>>  $startAccounts
     * @param  list<array<string, mixed>>  $projects
     */
    public function __construct(
        public readonly InstallationData $installation,
        public readonly ViewerData $viewer,
        public readonly ShellData $shell,
        public readonly NavigationData $navigation,
        public readonly array $drivers,
        public readonly array $startAccounts,
        public readonly array $projects,
        public readonly string|null $selectedProject,
    ) {}
}
