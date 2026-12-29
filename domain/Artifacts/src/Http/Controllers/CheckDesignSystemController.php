<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Controllers;

use App\Http\Responses\PageActionResponder;
use Domain\Artifacts\Http\Data\ZipReportData;
use Domain\Artifacts\Http\Requests\DesignSystemZipRequest;
use Domain\Artifacts\System\SystemZip;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Number;

/**
 * Reads a zip and says what it holds, without keeping any of it.
 */
final readonly class CheckDesignSystemController
{
    public const string REPORT = 'zipReport';

    public function __construct(private SystemZip $zips, private PageActionResponder $responder) {}

    public function __invoke(DesignSystemZipRequest $request): RedirectResponse
    {
        $zip = $request->zip();
        $intake = $this->zips->read($zip->getPathname());

        $this->zips->discard($intake);

        $size = Number::fileSize($zip->getSize());
        $report = ZipReportData::ofIntake($intake, $zip->getClientOriginalName(), $size);

        return $this->responder->backWithValue(self::REPORT, $report);
    }
}
