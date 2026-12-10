<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Controllers;

use App\Http\Responses\PrivatePanelResponse;
use Domain\Documents\Data\ReportPanelInput;
use Domain\Documents\Http\Loaders\ReportPanelLoader;
use Illuminate\Http\JsonResponse;

/**
 * @deprecated
 */
final readonly class ReportPanelController
{
    public function __construct(private ReportPanelLoader $panel) {}

    public function __invoke(string $recordKey): JsonResponse
    {
        $input = ReportPanelInput::validateAndCreate(['recordKey' => $recordKey]);

        return PrivatePanelResponse::for(($this->panel)($input));
    }
}
