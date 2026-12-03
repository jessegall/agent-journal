<?php

declare(strict_types=1);

namespace App\Http\View\Scripts;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\FormData;
use App\Profiles\Data\ProfileScriptData;
use App\Scripts\Resolvers\ProfileScriptResolver;
use App\Scripts\Resolvers\ScriptProfileKeyResolver;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The script page of one profile: its draft and the language the editor highlights, completes and checks.
 */
#[TypeScript]
final class ProfileScriptPage extends Data
{
    public readonly FormData $checkForm;

    public readonly FormData $saveForm;

    public readonly string $cleanLabel;

    public readonly string $problemsLabel;

    public function __construct(
        #[Resolver(ScriptProfileKeyResolver::class)]
        public readonly string $profile,
        #[Resolver(ProfileScriptResolver::class)]
        public readonly ProfileScriptData $script,
    ) {
        $profile = ['profile' => $this->profile];
        $this->checkForm = FormData::forAction('check', 'Check draft', route('scripts.check-draft', $profile, false));
        $this->saveForm = FormData::forAction('save', 'Save revision', route('scripts.save-draft', $profile, false));
        $this->cleanLabel = 'No problems found.';
        $this->problemsLabel = 'problems.';
    }

    public function title(): string
    {
        return "Script for {$this->profile}";
    }
}
