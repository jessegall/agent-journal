<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Pages;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Health\Enums\HealthUnit;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Core\Agents\Commands\CleanUpFreeAgents\CleanUpFreeAgentsCommand;
use Domain\Core\Agents\Data\AgentCopyListItemData;
use Domain\Core\Agents\Events\AgentChangeEvent;
use Domain\Core\Agents\Events\AgentCopyEvent;
use Domain\Core\Agents\Http\Requests\AgentCopiesRequest;
use Domain\Core\Agents\Models\Agent;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The agents with a copy of a project of their own, the largest first, and the button that cleans up after those nobody
 * needs any more. The menu of each says what keeps its copy.
 *
 * @extends ListPageLayout<Agent>
 */
#[TypeScript]
#[PageRequest(AgentCopiesRequest::class)]
#[Route('/agents/copies', 'agents.copies')]
final class AgentCopiesPage extends ListPageLayout
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('agents.pages.copies.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function query(): ListSource
    {
        return new ListQuery(Agent::query()->withCopy()->with('account')->largestCopyFirst());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function itemOf(object $record): ListPageItemData
    {
        return AgentCopyListItemData::fromAgent($record);
    }

    /**
     * The room all copies take together.
     */
    #[Override]
    protected function note(): Option
    {
        $bytes = (float) Agent::query()->withCopy()->sum('copy_bytes');

        return Option::when(
            $bytes > 0,
            static fn (): string => __('agents.pages.copies.total', ['size' => HealthUnit::Bytes->write($bytes)]),
        );
    }

    /**
     * The size of a copy, and what an agent is called and does.
     */
    #[Override]
    protected function resultReloadSignals(): array
    {
        return [AgentCopyEvent::class, AgentChangeEvent::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function frameReloadSignals(): array
    {
        return $this->resultReloadSignals();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(
            Icon::Agents,
            __('agents.pages.copies.empty_notice.title'),
            __('agents.pages.copies.empty_notice.text'),
        );
    }

    /**
     * Clean up the free ones, while there is any copy.
     */
    #[Override]
    protected function pendingAction(): Option
    {
        if (! Agent::query()->withCopy()->exists()) {
            return None::create();
        }

        $address = ReaderActionAddress::withoutRecord(CleanUpFreeAgentsCommand::class, [
            'notice' => __('agents.pages.copies.cleaning_up'),
        ]);

        $cleanUp = PageActionData::post(__('agents.pages.copies.clean_up'), $address)
            ->withConfirm(__('agents.pages.copies.clean_up_question'))
            ->withConfirmLine(__('agents.pages.copies.clean_up_line'))
            ->asDangerous();

        return new Some($cleanUp);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function pendingActionReloadSignals(): array
    {
        return $this->resultReloadSignals();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function listHref(): string
    {
        return route('agents.copies');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepsAbove(): array
    {
        return [BreadcrumbData::to(__('agents.title'), route('agents.index'))];
    }
}
