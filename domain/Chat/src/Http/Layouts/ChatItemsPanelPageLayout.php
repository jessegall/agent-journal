<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Http\Screens\Attributes\PanelComponent;

/**
 * A panel beside a chat that lists items the page sends, each as it stands in its own list.
 */
#[PanelComponent('components/panel/ChatRecordsPanel')]
abstract class ChatItemsPanelPageLayout extends ChatPanelPageLayout {}
