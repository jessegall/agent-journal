<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Controllers;

use App\Http\Responses\PrivateResponseHeaderSet;
use Domain\Documents\Data\ReportPanelInput;
use Domain\Documents\Http\Loaders\ReportPanelLoader;
use Illuminate\Http\JsonResponse;

final readonly class ReportPanelController
{
    public function __construct(private ReportPanelLoader $panel) {}

    public function __invoke(string $recordKey): JsonResponse
    {
        $input = ReportPanelInput::validateAndCreate(['recordKey' => $recordKey]);

        return new JsonResponse(($this->panel)($input), headers: ['Cache-Control' => PrivateResponseHeaderSet::NOT_STORED]);
    }
}
