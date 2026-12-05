<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Support;

use App\Agents\Models\Agent;
use App\Sessions\Contracts\AgentCatalogue;
use Domain\Documents\Data\DocumentFeedbackSectionData;
use Domain\Documents\Data\DocumentRecipientData;

/**
 * Who a document's feedback may be asked of, and where the ask is sent.
 */
final readonly class DocumentFeedbackOffer
{
    /**
     * The most agents the offer lists; more agents than this is not a working setup.
     */
    private const int AGENTS_READ_LIMIT = 50;

    public function __construct(private AgentCatalogue $agents) {}

    public function of(int $number): DocumentFeedbackSectionData
    {
        $agents = $this->agents->visibleQuery()->byCreatedAt()->limit(self::AGENTS_READ_LIMIT)->get()->all();
        $recipients = array_map($this->recipientOf(...), $agents);
        $address = route('documents.request-feedback', ['document' => $number], false);

        return DocumentFeedbackSectionData::from(['recipients' => $recipients, 'address' => $address]);
    }

    private function recipientOf(Agent $agent): DocumentRecipientData
    {
        $resource = $agent->asResource();

        return new DocumentRecipientData($resource->id, $resource->name);
    }
}
