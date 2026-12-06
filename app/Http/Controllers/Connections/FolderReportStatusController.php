<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections;

use App\Http\Handover\OneTimeCode;
use App\Http\Responses\PlainTextResponse;
use App\Projects\Enums\FolderReportStatus;
use App\Resolvers\Projects\ProjectExportAttemptResolver;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final readonly class FolderReportStatusController
{
    public function __construct(
        private OneTimeCode $codes,
        #[Resolver]
        private ProjectExportAttemptResolver $projectExportAttemptResolver,
    ) {}

    public function __invoke(Request $request): Response
    {
        $bearer = (string) $request->bearerToken();
        $status = $this->projectExportAttemptResolver->folderReportStatus($this->codes->digestOf($bearer))->resolve();
        $httpStatus = $status === FolderReportStatus::Unavailable ? Response::HTTP_NOT_FOUND : Response::HTTP_OK;

        return new PlainTextResponse($status->value."\n", $httpStatus);
    }
}
