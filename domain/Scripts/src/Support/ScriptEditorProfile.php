<?php

declare(strict_types=1);

namespace Domain\Scripts\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Drivers\Enums\ToolType;
use Domain\Profiles\Contracts\HiddenProfile;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\ProfilesDomain;
use Override;

/**
 * The hidden profile of the agent beside the script editor: it reads, changes and tests one script through the journal's
 * tools, and nothing else.
 */
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class ScriptEditorProfile implements HiddenProfile
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'scripts.script-editor';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return __('scripts.script_editor_profile.values.name');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function brief(): string
    {
        return __('scripts.script_editor_profile.brief');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function access(): ProfileAccessData
    {
        return ProfileAccessData::from([
            'tools' => [ToolType::Read, ToolType::Web],
            'journalTools' => ['scripts_read', 'script_language_read', 'scripts_update', 'script_test_runs_create'],
        ]);
    }
}
