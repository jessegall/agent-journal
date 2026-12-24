<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Controllers;

use Domain\JournalLinks\Data\Contract\PreviewResponseData;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Http\ContractRefused;
use Domain\JournalLinks\Http\Requests\JournalInvitePreviewRequest;
use Domain\JournalLinks\Support\JournalName;
use Illuminate\Http\JsonResponse;

/**
 * Shows a journal that has the code of an invite which chat it opens. It uses nothing up.
 */
final readonly class PreviewJournalInviteController
{
    public function __construct(private JournalName $name) {}

    /**
     * Answers with the name of this journal, the chat and until when the invite works.
     */
    public function __invoke(JournalInvitePreviewRequest $request): JsonResponse
    {
        $invite = $request->invite();

        try {
            $invite->assertOpen();
        } catch (JournalLinkRefused $refused) {
            throw ContractRefused::because($refused);
        }

        $response = PreviewResponseData::from([
            'journal' => $this->name->toContract(),
            'label' => $invite->label,
            'until' => $invite->expires_at,
        ]);

        return new JsonResponse($response);
    }
}
