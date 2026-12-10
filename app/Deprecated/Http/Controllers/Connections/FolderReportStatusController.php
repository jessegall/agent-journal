<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Connections;

use App\Deprecated\Http\Handover\OneTimeCode;
use App\Deprecated\Http\Resolvers\ReportedExportAttemptResolver;
use App\Deprecated\Http\Responses\PlainTextResponse;
use App\Deprecated\Projects\Enums\FolderReportStatus;
use App\Deprecated\Projects\Models\ProjectExportAttempt;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * @deprecated
 */
final readonly class FolderReportStatusController
{
    public function __construct(private OneTimeCode $codes) {}

    public function __invoke(Request $request): Response
    {
        $bearer = (string) $request->bearerToken();
        $digest = $this->codes->digestOf($bearer);
        $attempt = ReportedExportAttemptResolver::withCodeDigest($digest)->resolve();
        $status = $attempt->map(self::statusOf(...))->getOrElse(FolderReportStatus::Unavailable);
        $httpStatus = $status === FolderReportStatus::Unavailable ? Response::HTTP_NOT_FOUND : Response::HTTP_OK;

        return new PlainTextResponse($status->value."\n", $httpStatus);
    }

    private static function statusOf(ProjectExportAttempt $attempt): FolderReportStatus
    {
        return $attempt->report_status;
    }
}
