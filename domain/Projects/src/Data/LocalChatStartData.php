<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Http\Data\CreationOptionData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageComponentData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\NewChatStartSectionData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The menu option for a local folder and the panel shown while its chat starts.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class LocalChatStartData extends NewChatStartSectionData
{
    /**
     * The labels and instructions for the local connection panel.
     *
     * @var array{
     *     title: string, command: string, waiting: string, expires: string,
     *     endedTitle: string, endedText: string, cancel: string
     * }
     */
    #[Computed]
    public array $words {
        get => [
            'title' => __('projects.choices.local_start.connecting_title'),
            'command' => __('projects.choices.local_start_command_line'),
            'waiting' => __('projects.pages.setups.local.waiting_label'),
            'expires' => __('projects.pages.setups.local.expires_label'),
            'endedTitle' => __('projects.pages.setups.local.ended_title'),
            'endedText' => __('projects.pages.setups.local.ended_text'),
            'cancel' => __('projects.choices.local_start.cancel_label'),
        ];
    }

    /**
     * @param  CreationOptionData  $option
     * @param  string  $createHref
     * @param  string  $connectingHref
     * @param  bool  $isConnecting
     * @param  Option<string>  $command
     * @param  Option<string>  $expiresAt
     * @param  Option<PageActionData>  $renewal
     * @param  string  $cancelHref
     * @param  Option<string>  $startedChatHref
     */
    public function __construct(
        public readonly CreationOptionData $option,
        public readonly string $createHref,
        public readonly string $connectingHref,
        public readonly bool $isConnecting,
        public readonly Option $command,
        public readonly Option $expiresAt,
        public readonly Option $renewal,
        public readonly string $cancelHref,
        public readonly Option $startedChatHref,
    ) {
        $component = PageComponentData::ofPage(self::class, 'components/LocalChatStart');

        parent::__construct($component);
    }
}
