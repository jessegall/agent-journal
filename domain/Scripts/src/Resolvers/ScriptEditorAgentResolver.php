<?php

declare(strict_types=1);

namespace Domain\Scripts\Resolvers;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Scripts\Dtos\Support\EditorSource;
use Domain\Scripts\Models\ScriptEditor;
use PhpOption\Option;

/** @extends AbstractResolver<Option<ScriptEditor>> */
final class ScriptEditorAgentResolver extends AbstractResolver
{
    /**
     * @param  ScriptEditorResolver<Option<ScriptEditor>>  $editor
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Load('currentScriptEditorBinding')]
        #[Scoped(ScriptEditorResolver::EDITING_SCRIPT, new Bind('key', 'selection'), new Bind('ownerId', 'selection'))]
        private readonly ScriptEditorResolver $editor,

    ) {}

    public static function forSource(string $key, string $ownerId): self
    {
        $selection = new EditorSource($key, $ownerId);
        $context = ResolverContext::of(['selection' => $selection]);
        $readers = ResolverFactory::readersFor(self::class, $context);

        /** @var ScriptEditorResolver<Option<ScriptEditor>> $editor */
        $editor = $readers['editor'];

        return new self($editor);
    }

    protected function resolveValue(): Option
    {
        return $this->editor->resolve();
    }
}
