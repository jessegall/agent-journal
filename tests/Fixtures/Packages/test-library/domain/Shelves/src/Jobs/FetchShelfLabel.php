<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Shelves\Jobs;

use App\Drivers\Contracts\LockedFileSource;
use App\Drivers\Dto\LockedFile;
use App\Engine\Bus\Contracts\Job;
use Illuminate\Contracts\Config\Repository;

/**
 * Downloads the sheet the shelf labels are printed on.
 */
final readonly class FetchShelfLabel implements Job
{
    private const string ADDRESS = 'https://labels.example/sheet.pdf';

    /**
     * Downloads the sheet to the storage folder.
     */
    public function handle(LockedFileSource $files, Repository $config): void
    {
        $sheet = LockedFile::of(self::ADDRESS, 'sheet.pdf', 'sha256', hash('sha256', ''));

        $files->fetch($sheet, $config->get('view.compiled').'/sheet.pdf');
    }
}
