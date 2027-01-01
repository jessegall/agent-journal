<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Controllers;

use App\Engine\Triggers\TriggerPluralReader;
use Domain\Automation\Data\TriggerPluralsData;
use Domain\Automation\Http\Requests\TriggerPluralsRequest;

/**
 * Shows the forms the words of a trigger count in, while they are typed.
 */
final readonly class ShowTriggerPluralsController
{
    public function __construct(private TriggerPluralReader $plurals) {}

    /**
     * The forms of each word the form holds.
     */
    public function __invoke(TriggerPluralsRequest $request): TriggerPluralsData
    {
        return new TriggerPluralsData($this->plurals->read($request->words()));
    }
}
