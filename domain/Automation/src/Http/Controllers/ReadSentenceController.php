<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Controllers;

use Domain\Automation\Data\SentenceReadingData;
use Domain\Automation\Http\Requests\ReadSentenceRequest;
use Domain\Automation\Support\SentenceReader;

/**
 * Says whether what somebody types asks for an automation, before anything is made of it.
 */
final readonly class ReadSentenceController
{
    public function __construct(private SentenceReader $sentences) {}

    /**
     * The reading of the sentence in the chat of the request.
     */
    public function __invoke(ReadSentenceRequest $request): SentenceReadingData
    {
        $asked = $this->sentences->fieldsOf($request->sentence(), $request->place(), $request->timezone());

        return SentenceReadingData::from(['asksForAutomation' => $asked->isDefined()]);
    }
}
