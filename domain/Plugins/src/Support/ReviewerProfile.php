<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Drivers\Enums\ToolType;
use Domain\Profiles\Contracts\HiddenProfile;
use Domain\Profiles\ProfilesDomain;
use Override;

/**
 * The hidden profile of the agent that reviews a check: it reads the check, its files and the skills of the plugin, and
 * gives its result. It writes nothing, opens no web page and starts no other
 * agent.
 */
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class ReviewerProfile implements HiddenProfile
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'plugins.reviewer';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return __('plugins.reviewer_profile.values.name');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function brief(): string
    {
        return __('plugins.reviewer_profile.brief');
    }

    /**
     * {@inheritDoc}
     *
     * @return list<ToolType>
     */
    #[Override]
    public function tools(): array
    {
        return [ToolType::Read, ToolType::Skill];
    }

    /**
     * {@inheritDoc}
     *
     * @return list<string>
     */
    #[Override]
    public function journalTools(): array
    {
        return ['plugin_checks_read', 'plugin_files_index', 'plugin_files_read', 'plugin_reviews_give'];
    }
}
