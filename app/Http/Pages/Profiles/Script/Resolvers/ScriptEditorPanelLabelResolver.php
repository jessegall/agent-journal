<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles\Script\Resolvers;

use App\Http\Pages\Profiles\Script\Contracts\ScriptEditorConversationContribution;
use App\Http\Pages\Resolver;

/**
 * The label of the tab that holds the script editor's own panel, as the capability that gives the panel names it.
 *
 * @extends Resolver<string>
 */
final class ScriptEditorPanelLabelResolver extends Resolver
{
    public function __construct(private readonly ScriptEditorConversationContribution $editor) {}

    public function resolve(): string
    {
        return $this->editor->panelLabel();
    }
}
