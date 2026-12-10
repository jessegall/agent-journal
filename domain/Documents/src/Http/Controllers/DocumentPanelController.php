<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Controllers;

use App\Http\Responses\PrivatePanelResponse;
use Domain\Documents\Data\DocumentPanelInput;
use Domain\Documents\Http\Loaders\DocumentPanelLoader;
use Illuminate\Http\JsonResponse;

/**
 * @deprecated
 */
final readonly class DocumentPanelController
{
    public function __construct(private DocumentPanelLoader $panel) {}

    public function __invoke(string $recordKey): JsonResponse
    {
        $input = DocumentPanelInput::validateAndCreate(['recordKey' => $recordKey]);

        return PrivatePanelResponse::for(($this->panel)($input));
    }
}
