<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Support;

use App\Sessions\Contracts\AgentDirectory;
use App\Support\HomeAgent;
use Domain\Documents\Data\DocumentFeedbackPartData;
use Domain\Documents\Data\DocumentRecipientData;

/**
 * Who a document's feedback may be asked of, and where the ask is sent.
 */
final readonly class DocumentFeedbackOffer
{
    public function __construct(private AgentDirectory $agents) {}

    public function of(int $number): DocumentFeedbackPartData
    {
        $recipients = array_map($this->recipientOf(...), $this->agents->visible());
        $address = route('documents.request-feedback', ['document' => $number], false);

        return DocumentFeedbackPartData::from(['recipients' => $recipients, 'address' => $address]);
    }

    private function recipientOf(HomeAgent $agent): DocumentRecipientData
    {
        return new DocumentRecipientData($agent->agentId, $agent->name);
    }
}
