<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\NextStepData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a press on a repository does: where it is posted, what is shown while access is checked, and the way to a token
 * when access is refused.
 */
#[TypeScript]
final class RepositoryPickData extends JournalData
{
    public function __construct(
        public readonly string $href,
        public readonly string $checkingLabel,
        public readonly string $tokenLabel,
        public readonly NextStepData $tokenStep,
    ) {}

    /**
     * The pick with the step that takes a token.
     */
    public static function withTokenAt(NextStepData $tokenStep): self
    {
        return self::from([
            'href' => route('setup.connect.github.repositories.store'),
            'checkingLabel' => __('integrations.pages.setups.github_repositories.checking_label'),
            'tokenLabel' => __('integrations.pages.setups.github_repositories.use_token_label'),
            'tokenStep' => $tokenStep,
        ]);
    }
}
