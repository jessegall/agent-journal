<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Resources\InboxResource;
use Domain\Chat\Contracts\Docking\DockableProvider;
use Domain\Chat\Contracts\Docking\DockRegistry;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Dtos\Support\AttachedChatSelection;
use Domain\Chat\Exceptions\ChatUnavailable;
use Domain\Chat\Exceptions\DockDefinitionInvalid;
use Domain\Chat\Exceptions\DockSourceUnavailable;
use Domain\Chat\Http\Support\AttachedChatResolver;
use Domain\Chat\Models\Chat;
use Domain\Chat\Support\Cards\DockIdentity;
use Illuminate\Container\Container;
use Illuminate\Support\Collection;

/**
 * What a dock or an undock checks before it touches the dock: the chat the actor is a member of, named by its inbox,
 * then the source through its registered owner, readable now and of the type it was registered as, apart from any
 * placement.
 *
 * @deprecated
 */
final readonly class DockRequestValidator
{
    public function __construct(

        private ViewerChatResolver $chats,
        private CurrentActor $actors,
        private DockRegistry $registry,
        private Container $container,

    ) {}

    /**
     * The chats the current actor is attached to now, as the choices an Add to chat offers: each inbox id with its
     * label.
     *
     * @return list<array{value: string, label: string}>
     */
    public function joinedChats(): array
    {
        $joined = $this->chats->resolve();

        $options = $joined->map(fn (Inbox $inbox) => [
            'value' => $inbox->id,
            'label' => $inbox->label,
        ]);

        return array_values($options->all());
    }

    /**
     * The chat a journal caller means: the one whose inbox it names, which it must be attached to, or else the only
     * one it has. With several and none named it refuses, and docks nothing.
     */
    public function selectedInbox(string|null $chat = null): Inbox
    {
        if ($chat !== null) {
            return $this->attachedChat($chat);
        }

        $joined = $this->chats->resolve();

        if ($joined->isEmpty()) {
            throw ChatUnavailable::none();
        }

        if ($this->hasAmbiguousDockSource($joined)) {
            throw ChatUnavailable::unnamed();
        }

        return $joined->sole();
    }

    /**
     * The chat of this inbox id, which the caller must be attached to.
     */
    private function attachedChat(string $inboxId): Chat
    {
        $selection = new AttachedChatSelection($this->actors->actor(), $inboxId);
        $chat = AttachedChatResolver::of($selection)->resolve();

        return $chat;
    }

    /**
     * Refuses a source its owner does not register, cannot show in the presentation or the actor cannot read now.
     *
     * @throws DockSourceUnavailable
     */
    public function assertReadable(
        InboxResource $inbox,
        DockIdentity $source,
        string $presentation = DockDefinition::DEFAULT_PRESENTATION,
    ): void {
        try {
            $definition = $this->registry->definition($source->type);
        } catch (DockDefinitionInvalid $unknown) {
            throw DockSourceUnavailable::unsupported($source->type, $presentation, $unknown);
        }

        if (! $this->offersPresentation($presentation, $definition)) {
            throw DockSourceUnavailable::unsupported($source->type, $presentation);
        }

        $definition->assertOwns($this->providerOf($definition)->requireReadable($definition, $inbox, $source->id));
    }

    private function providerOf(DockDefinition $definition): DockableProvider
    {
        /**
         * @var DockableProvider $provider
         */
        $provider = $this->container->make($definition->provider);

        return $provider;
    }

    /**
     * @param  \Illuminate\Support\Collection<*, *>  $joined
     */
    private function hasAmbiguousDockSource(Collection $joined): bool
    {
        return $joined->count() > 1;
    }

    private function offersPresentation(string $presentation, DockDefinition $definition): bool
    {
        return in_array($presentation, $definition->presentations, true);
    }
}
