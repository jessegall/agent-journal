<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Controllers;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Automation\Data\ChatAutomationChoicesData;
use Domain\Automation\Http\Requests\AutomationChoicesRequest;
use Domain\Automation\Http\Resolvers\ChatAutomationReader;
use Domain\Chat\ChatDomain;

/**
 * Shows what the form of an automation lets someone choose from, once it opens.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ShowAutomationChoicesController
{
    public function __construct(private ChatAutomationReader $reader) {}

    /**
     * The choices in the chat of the request.
     */
    public function __invoke(AutomationChoicesRequest $request): ChatAutomationChoicesData
    {
        return $this->reader->choicesIn($request->place());
    }
}
