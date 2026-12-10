<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat;

use App\Deprecated\Http\Attributes\DataResolver;
use Domain\Chat\Data\AgentOptionData;
use Domain\Chat\Data\AgentPageData;
use Domain\Chat\Data\ChatScrollScopesData;
use Domain\Chat\Data\ScrollReadFailureData;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatScrollScopesDataResolver;
use Domain\Chat\Http\Support\AgentChoiceSource;
use Domain\Chat\Http\Support\ChatScrollSource;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\Optional as TypeScriptOptional;

/**
 * @deprecated
 */
trait HasChatScroll
{
    #[Hidden, FromContainer(ChatScrollSource::class)]
    public ChatScrollSource $scroll;

    #[Hidden, FromContainer(AgentChoiceSource::class)]
    public AgentChoiceSource $choiceProps;

    #[Computed, TypeScriptOptional]
    public OptionalProp|AgentPageData|ScrollReadFailureData $agentChoices {
        get => $this->choiceProps->choices();
    }

    /**
     * @var OptionalProp|list<AgentOptionData>
     */
    #[Computed, TypeScriptOptional, DataCollectionOf(AgentOptionData::class)]
    #[LiteralTypeScriptType('%AgentOptionData%[]', references: ['AgentOptionData' => AgentOptionData::class])]
    public OptionalProp|array $chatTabAgents {
        get => $this->choiceProps->tabAgents();
    }

    #[DataResolver(ChatScrollScopesDataResolver::class)]
    public ClosureLazy|ChatScrollScopesData $chatScrollScopes;
}
