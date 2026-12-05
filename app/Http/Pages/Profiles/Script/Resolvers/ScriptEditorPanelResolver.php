<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles\Script\Resolvers;

use App\Http\Pages\Profiles\Script\Contracts\ScriptEditorConversationContribution;
use App\Http\Pages\Resolver;
use Spatie\LaravelData\Optional;

/**
 * @extends Resolver<string|Optional>
 */
final class ScriptEditorPanelResolver extends Resolver
{
    public function __construct(private readonly ScriptEditorConversationContribution $editor) {}

    public function resolve(): string|Optional
    {
        return $this->editor->panel();
    }
}
