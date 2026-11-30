<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chats;

use App\Http\Components\Page\RecipePage;
use App\Web\Attributes\Live;
use App\Web\Creation\Buildable;
use Domain\Chat\Http\Pages\Chats\ShowFields as ChatPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[Live(Live::AGENT_ACTIVITY)]
final class Show extends RecipePage
{
    /**
     * @use Buildable<ChatPageDataFields>
     */
    use Buildable;

    protected const string TITLE = 'Chat';

    protected const string FIELDS = ChatPageDataFields::class;
}
