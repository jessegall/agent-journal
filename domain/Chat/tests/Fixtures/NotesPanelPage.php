<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Fixtures;

use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\Contracts\ChatStepEvent;
use Domain\Chat\Data\ChatTerminalLineData;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Chat\Http\Resolvers\ChatTerminalDataResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * A panel another domain adds beside a chat, as its domain class registers it.
 */
#[EmptyNotice('No notes yet', new Some('Each note shows here.'))]
#[PanelComponent('components/display/ChatActivityPanel')]
#[ChildScreen('test-notes', 'chats.test-notes', 'Test notes', Icon::Lines, 15)]
final class NotesPanelPage extends ChatPanelPageLayout
{
    /**
     * What the panel lists.
     *
     * @var list<ChatTerminalLineData>
     */
    #[DataCollectionOf(ChatTerminalLineData::class)]
    #[DataResolver(ChatTerminalDataResolver::class, reloadSignals: [ChatStepEvent::class])]
    public LiveProp|array $items;
}
