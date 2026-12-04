<?php

declare(strict_types=1);

namespace App\Http\Pages\ProfileScript;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\FormData;
use App\Http\Pages\PageObject;
use App\Http\Pages\ProfileScript\Resolvers\ProfileScriptResolver;
use App\Http\Pages\ProfileScript\Resolvers\ScriptProfileKeyResolver;
use App\Profiles\Data\ProfileScriptData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The script page of one profile: its draft and the language the editor highlights, completes and checks.
 */
#[TypeScript]
final class ProfileScriptPage extends PageObject
{
    public const string COMPONENT = 'scripts/Index';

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

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function tabTitle(): string
    {
        return $this->title();
    }
}
