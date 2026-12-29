<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Commands\HandOverExtensionFiles\HandOverExtensionFilesCommand;
use App\Engine\Extensions\Commands\InstallExtension\InstallExtensionCommand;
use App\Engine\Extensions\Commands\KeepExtensionTables\KeepExtensionTablesCommand;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;

/**
 * Takes a version through what the updater does with it, for a test that has an owner and a report folder.
 */
trait HandsOverExtensions
{
    /**
     * Approves the version and hands its files over, as an install that then fails leaves it.
     */
    private function handOverVersion(string $versionId): void
    {
        $this->dispatch(new InstallExtensionCommand($versionId));
        // The updater takes the request before it asks for the files.
        File::delete(config('journal.updates.folder').'/requests/extension-request');
        $this->dispatch(new HandOverExtensionFilesCommand($versionId, CarbonImmutable::now()));
    }

    /**
     * Hands the version over and notes its tables, as an install that switched over does.
     */
    private function installVersion(string $versionId): void
    {
        $this->handOverVersion($versionId);
        $this->dispatch(new KeepExtensionTablesCommand($versionId, []));
    }
}
