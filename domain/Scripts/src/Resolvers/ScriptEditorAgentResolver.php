<?php

declare(strict_types=1);

namespace Domain\Scripts\Resolvers;

use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Domain\Scripts\Dtos\Support\EditorSource;
use Domain\Scripts\Models\ScriptEditor;
use PhpOption\Option;

/** @extends AbstractResolver<Option<ScriptEditor>> 
 * @deprecated
 */
final class ScriptEditorAgentResolver extends AbstractResolver
{
    /**
     * @param  ScriptEditorResolver<Option<ScriptEditor>>  $editor
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Load('currentScriptEditorBinding')]
        private readonly ScriptEditorResolver $editor,

        // ----------[ Dependencies ]----------

        private readonly EditorSource $source,

    ) {}

    public static function forSource(string $key, string $ownerId): self
    {
        $selection = new EditorSource($key, $ownerId);
        $context = ResolverContext::of(['selection' => $selection]);
        $readers = ResolverFactory::readersFor(self::class, $context);

        /** @var ScriptEditorResolver<Option<ScriptEditor>> $editor */
        $editor = $readers['editor'];

        return new self($editor, $selection);
    }

    protected function resolveValue(): Option
    {
        return $this->editor->editingScript($this->source->key, $this->source->ownerId)->resolve();
    }
}
