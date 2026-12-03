<?php

declare(strict_types=1);

namespace App\Projects\Support;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\View\Factory;
use SensitiveParameter;

/**
 * The script a folder's one line fetches by its one-time code and runs: it checks it runs on the journal's machine,
 * then reports the folder it runs in with that code. Only the holder of the code can fetch it.
 */
final readonly class FolderReportScript
{
    public function __construct(private Factory $views, private MachineMark $mark, private UrlGenerator $urls) {}

    public function text(#[SensitiveParameter] string $code): string
    {
        $values = [
            'code' => $code,
            'machineLine' => $this->mark->machineLine(),
            'reportAddress' => $this->urls->route('connections.projects.folder-reports'),
        ];

        return $this->views->make('generators.folder-report-script', $values)->render();
    }
}
