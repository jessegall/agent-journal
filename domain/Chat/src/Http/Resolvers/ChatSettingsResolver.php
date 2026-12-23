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

        return ChatSettingsData::from([
            'letsSubagentsReadOutside' => ChatSettings::ofChat($chatId)->lets_subagents_read_outside,
            'isEditable' => $this->policy->write($chatId),
            'href' => route('chats.settings.update', $chatId),
        ]);
    }
}
