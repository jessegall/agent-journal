<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatSettingsData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Models\ChatSettings;
use Domain\Chat\Policies\ChatPolicy;
use Override;

/**
 * Reads the settings of the open chat.
 *
 * @implements PageResolver<ChatSettingsData>
 */
final readonly class ChatSettingsResolver implements PageResolver
{
    public function __construct(private ChatRequest $request, private ChatPolicy $policy) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ChatSettingsData
    {
        $chatId = $this->request->recordId();
        $settings = ChatSettings::ofChat($chatId);

        return ChatSettingsData::from([
            'letsSubagentsReadOutside' => $settings->lets_subagents_read_outside,
            'notifiesWhenBehind' => $settings->notifies_when_behind,
            'isEditable' => $this->policy->update($chatId),
            'href' => route('chats.settings.update', $chatId),
        ]);
    }
}
