<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use App\Http\Requests\RecordRequest;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Container\Attributes\Scoped;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A request about the messages between agents open in the panel beside a chat.
 */
#[Scoped]
final class AgentMessagesRequest extends RecordRequest
{
    use ParsesOptionalInput;

    /**
     * The route parameter that names the message the panel opens at.
     */
    public const string OPENED_MESSAGE = 'at';

    /**
     * The inbox the agents write in; not found when the chat shows no box of it.
     */
    #[Override]
    public function record(): InboxContract
    {
        return once($this->shownInbox(...));
    }

    /**
     * The inbox the address names, once the chat shows a box of it.
     */
    private function shownInbox(): InboxContract
    {
        $isShown = ChatMark::query()
            ->inInbox((string) $this->route('inbox'))
            ->messageBoxesOf($this->recordId())
            ->exists();

        if (! $isShown) {
            throw new NotFoundHttpException();
        }

        return $this->makeApi(InboxesApi::class)
            ->findFirst(InboxFilters::all()->withMembers()->only([$this->recordId()]))->get();
    }

    /**
     * The message the panel opens at; none when the address names none.
     *
     * @return Option<string>
     */
    public function openedMessageId(): Option
    {
        /**
         * @var string|null $id
         */
        $id = $this->route(self::OPENED_MESSAGE);

        return Option::fromValue($id)
            ->orElse($this->optionalString(self::OPENED_MESSAGE));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function routeParameter(): string
    {
        return self::PANEL_PARAMETER;
    }
}
