<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\NewChatStartSectionData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The panel shown while a chat in a local folder starts.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class LocalChatStartData extends NewChatStartSectionData
{
    /**
     * The labels and instructions for the local connection panel.
     *
     * @var array{
     *     waiting: string, expires: string, endedTitle: string, endedText: string
     * }
     */
    #[Computed]
    public array $words {
        get => [
            'waiting' => __('projects.pages.setups.local.waiting_label'),
            'expires' => __('projects.pages.setups.local.expires_label'),
            'endedTitle' => __('projects.pages.setups.local.ended_title'),
            'endedText' => __('projects.pages.setups.local.ended_text'),
        ];
    }

    /**
     * @param  bool  $canConnect  whether the user can link a folder from here
     * @param  string  $createHref
     * @param  string  $connectingHref
     * @param  bool  $isConnecting
     * @param  Option<string>  $command
     * @param  Option<string>  $expiresAt
     * @param  Option<PageActionData>  $renewal
     * @param  Option<string>  $startedChatHref
     * @param  Option<LinkedFolderData>  $linked  the folder once it is linked, until its chat opens
     */
    public function __construct(
        public readonly bool $canConnect,
        public readonly string $createHref,
        public readonly string $connectingHref,
        bool $isConnecting,
        public readonly Option $command,
        public readonly Option $expiresAt,
        public readonly Option $renewal,
        public readonly Option $startedChatHref,
        public readonly Option $linked,
    ) {
        $component = PageComponentData::ofPage(self::class, 'components/LocalChatStart');

        parent::__construct($component, $isConnecting);
    }
}
