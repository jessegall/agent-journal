<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Extensions;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\NewAgentChoice;
use Domain\Chat\Data\NewAgentChoiceData;
use Domain\Chat\Data\NewAgentOptionData;
use Domain\Toolkits\Commands\ChooseAgentImage\ChooseAgentImageCommand;
use Domain\Toolkits\Models\ToolkitImage;
use Override;

/**
 * The image the agent of a new chat starts on in place of the usual one.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class NewAgentImage implements NewAgentChoice
{
    /**
     * The most images to choose from.
     */
    private const int LIMIT = 100;

    public function __construct(private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'image';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function order(): int
    {
        return 20;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function offer(): NewAgentChoiceData
    {
        $images = ToolkitImage::query()->live()->orderedByName()->limit(self::LIMIT)->get();

        return NewAgentChoiceData::from([
            'key' => $this->key(),
            'label' => __('toolkits.new_agent_image.label'),
            'emptyLabel' => __('toolkits.new_agent_image.empty'),
            'options' => $images->map(static fn (ToolkitImage $image): NewAgentOptionData => (
                NewAgentOptionData::from([
                    'value' => $image->id,
                    'label' => $image->name,
                ])
            ))->values()->all(),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function runsOn(string $value): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function giveTo(string $agentActorId, string $value): void
    {
        $this->commands->dispatch(new ChooseAgentImageCommand($value, $agentActorId));
    }
}
