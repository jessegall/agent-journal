<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Projects\Enums\FolderReportStatus;
use App\Projects\Models\ProjectExportAttempt;
use App\Support\Handover\OneTimeCode;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final readonly class FolderReportStatusController
{
    public function __construct(private OneTimeCode $codes) {}

    public function __invoke(Request $request): Response
    {
        $bearer = (string) $request->bearerToken();
        $status = ProjectExportAttempt::resolveFolderReportStatus($this->codes->digestOf($bearer));
        $httpStatus = $status === FolderReportStatus::Unavailable ? Response::HTTP_NOT_FOUND : Response::HTTP_OK;

        return new Response($status->value."\n", $httpStatus, [
            'Cache-Control' => 'no-store',
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }
}
