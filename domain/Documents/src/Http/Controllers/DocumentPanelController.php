<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Controllers;

use App\Http\Responses\PrivateResponseHeaderSet;
use Domain\Documents\Data\DocumentPanelInput;
use Domain\Documents\Http\Loaders\DocumentPanelLoader;
use Illuminate\Http\JsonResponse;

final readonly class DocumentPanelController
{
    public function __construct(private DocumentPanelLoader $panel) {}

    public function __invoke(string $recordKey): JsonResponse
    {
        $input = DocumentPanelInput::validateAndCreate(['recordKey' => $recordKey]);

        return new JsonResponse(($this->panel)($input), headers: ['Cache-Control' => PrivateResponseHeaderSet::NOT_STORED]);
    }
}
