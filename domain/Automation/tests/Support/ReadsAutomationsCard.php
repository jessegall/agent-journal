<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Http\Cards\AutomationsCard;
use Domain\Automation\Models\Automation;
use Domain\Chat\ChatDomain;
use Domain\Chat\Tests\Support\OpensCards;
use Domain\Core\Inboxes\Models\Inbox;
use Inertia\Testing\ReloadRequest;
use Tests\Support\EngineTestCase;

/**
 * Reads the card of the automations of a chat, and sends what its form sends.
 *
 * @phpstan-require-extends EngineTestCase
 */
#[RequiresOptionalDomain(ChatDomain::class)]
trait ReadsAutomationsCard
{
    use OpensCards;

    /**
     * The automations of the card.
     *
     * @return array<string, mixed>
     */
    private function reachCardIn(string $home): array
    {
        return $this->reloadedCard($home)['automations'];
    }

    /**
     * Reads only the card, as the browser does when opening it.
     *
     * @return array<string, mixed>
     */
    private function reloadedCard(string $home): array
    {
        $url = route('chats.show', $home);
        $name = AutomationsCard::contentName();
        $reload = new ReloadRequest($url, 'chat/Chat', '', only: $name, app: $this->app);
        $page = $reload()->assertSuccessful()->viewData('page');

        return data_get($page['props'], $name);
    }

    /**
     * What the open card shows.
     *
     * @return array<string, mixed>
     */
    private function automationsIn(string $chatId): array
    {
        return $this->cardIn($chatId, AutomationsCard::class)['automations'];
    }

    /**
     * What the form of the card lets someone choose from, as the browser reads it when the form opens.
     *
     * @return array<string, mixed>
     */
    private function choicesIn(string $chatId): array
    {
        $place = RecordReference::to(Inbox::class, $chatId)->toText();

        return $this->postJson(route('automation_choices.show'), ['place' => $place])->assertSuccessful()->json();
    }

    /**
     * A request sent from the page of the chat.
     */
    private function fromChat(string $chatId): static
    {
        return $this->from(route('chats.show', $chatId));
    }

    /**
     * The address that makes an automation at once.
     */
    private static function creationAddress(): string
    {
        return ReaderActionAddress::withoutRecord(CreateAutomationCommand::class);
    }
}
