<?php

declare(strict_types=1);

namespace Domain\Scripts\Resolvers;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Carbon\CarbonImmutable;
use Domain\Scripts\Dtos\Support\EditorDeadline;
use Domain\Scripts\Models\ScriptEditor;
use Illuminate\Support\Collection;

/** @extends AbstractResolver<Collection<int, ScriptEditor>> */
final class DueScriptEditorResolver extends AbstractResolver
{
    /**
     * @param  ScriptEditorResolver<Collection<int, ScriptEditor>>  $editors
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('currentScriptEditorBinding')]
        #[Scoped(ScriptEditorResolver::DUE_SCRIPT_EDITOR, new Bind('now', 'selection'), new Bind('limit', 'selection'))]
        private readonly ScriptEditorResolver $editors,

    ) {}

    public static function byDeadline(CarbonImmutable $now, int $limit): self
    {
        $selection = new EditorDeadline($now, $limit);
        $context = ResolverContext::of(['selection' => $selection]);
        $readers = ResolverFactory::readersFor(self::class, $context);

        /** @var ScriptEditorResolver<Collection<int, ScriptEditor>> $editors */
        $agents = $readers['editors'];

        return new self($agents);
    }

    protected function resolveValue(): Collection
    {
        return $this->editors->resolve();
    }
}
