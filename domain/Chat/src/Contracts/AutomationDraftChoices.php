<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Options\Option;
use Domain\Chat\Data\ChatAutomationChoicesData;

/**
 * Supplies the choices available to a writer drafting an automation in the current chat.
 */
interface AutomationDraftChoices
{
    /**
     * The actions and speakers available in the chat.
     *
     * @return Option<ChatAutomationChoicesData>
     */
    public function draftChoices(): Option;
}
