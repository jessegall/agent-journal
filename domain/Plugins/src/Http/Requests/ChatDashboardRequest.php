<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Requests;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Requests\Concerns\ChecksChatInput;
use Domain\Plugins\Http\Support\ChatDashboardFinder;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Illuminate\Container\Attributes\Scoped;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The request of a chat with the dashboard of a plugin beside it.
 */
#[Scoped]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ChatDashboardRequest extends ChatRequest implements ChecksChatInput
{
    /**
     * @return array<string, list<mixed>>
     */
    #[Override]
    public function rules(): array
    {
        return [
            ...parent::rules(),
            ProjectDashboardRequest::PAGE => ProjectDashboardRequest::PAGE_RULES,
        ];
    }

    /**
     * The choice behind the dashboard, read once for the visit; not found when no agent of the chat works in a project the
     * plugin is on for.
     */
    public function choice(): ProjectPlugin
    {
        return once(fn (): ProjectPlugin => $this->makeApi(ChatDashboardFinder::class)
            ->choiceIn($this->record(), (string) $this->route('plugin'))
            ->getOrThrow(new NotFoundHttpException()));
    }

    /**
     * The plugin the address names as the record whose changes alone reload its dashboard.
     */
    public function pluginPlace(): RecordReference
    {
        return RecordReference::to(Plugin::class, (string) $this->route('plugin'));
    }

    /**
     * The page of the dashboard that is open; none for the first one.
     *
     * @return Option<string>
     */
    public function pageKey(): Option
    {
        return $this->optionalString(ProjectDashboardRequest::PAGE);
    }
}
