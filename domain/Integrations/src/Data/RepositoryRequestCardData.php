<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Actors\ActorNameReader;
use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Data\RecordCardValueData;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Integrations\Http\Support\RepositoryDecisionReader;
use Domain\Integrations\Models\RepositoryRequest;
use Illuminate\Container\Container;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of repositories the user of an account is asked to allow.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class RepositoryRequestCardData extends RecordCardData
{
    /**
     * The component that draws the repositories under the title, by its path from the domain's resources/js folder.
     */
    private const string BODY = 'exports/RepositoryRequestCardBody';

    public function __construct(
        string $label,
        string $title,
        ReaderStateData $badge,
        RecordCardStatus $status,
        string $href,
        public readonly RepositoryDecisionData $decision,
    ) {
        $body = PageComponentData::ofPage(self::class, self::BODY);

        parent::__construct($label, $title, Icon::Github, $badge, $status, $href, $body);
    }

    /**
     * The card of the request: that it waits for the viewer or for the user of the account, or that it was answered.
     */
    public static function fromRepositoryRequest(RepositoryRequest $repositoryRequest): self
    {
        $container = Container::getInstance();
        $names = $container->make(ActorNameReader::class);
        $decisions = $container->make(RepositoryDecisionReader::class);
        $chatNames = $decisions->chatNamesOf([$repositoryRequest->inbox_id]);
        $decision = $decisions->decisionOf($repositoryRequest, $chatNames);

        $isWaiting = $repositoryRequest->isWaiting();
        $userName = $names->nameOrGone($repositoryRequest->account->owner_actor_id);

        $value = match (true) {
            ! $isWaiting => RecordCardValueData::text(self::outcomeOf($decision)),
            $decision->repositories !== [] => RecordCardValueData::waitsForViewer(),
            default => RecordCardValueData::text(__('integrations.repository_request.waits_for', [
                'name' => $userName,
            ])),
        };

        $title = match (true) {
            $repositoryRequest->is_for_others => __('integrations.repository_request.asked', [
                'name' => $names->nameOrGone($repositoryRequest->actor_id),
            ]),
            ! $isWaiting && $repositoryRequest->holdsAllowed() => __('integrations.repository_request.title_allowed'),
            default => __('integrations.repository_request.title'),
        };

        $card = new self(
            $repositoryRequest->account->service_name,
            $title,
            ReaderStateData::of($value->text->getOrElse(''), $value->tone),
            $isWaiting ? RecordCardStatus::Waiting : RecordCardStatus::Ended,
            route('chats.integrations', ['inbox' => $repositoryRequest->inbox_id]),
            $decision,
        );

        return $card->withValue($value);
    }

    /**
     * What was decided in a word when that is the same for each repository, or only that it was.
     */
    private static function outcomeOf(RepositoryDecisionData $decision): string
    {
        $decisions = array_unique(array_column($decision->decided, 'decision'));

        if (count($decisions) === 1) {
            return array_first($decisions);
        }

        return __('integrations.repository_request.answered');
    }
}
