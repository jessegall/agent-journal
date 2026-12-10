<?php

declare(strict_types=1);

namespace Domain\Scripts\Resolvers;

use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Carbon\CarbonImmutable;
use Domain\Scripts\Dtos\Support\EditorDeadline;
use Domain\Scripts\Models\ScriptEditor;
use Illuminate\Support\Collection;

/** @extends AbstractResolver<Collection<int, ScriptEditor>> 
 * @deprecated
 */
final class DueScriptEditorResolver extends AbstractResolver
{
    /**
     * @param  ScriptEditorResolver<Collection<int, ScriptEditor>>  $editors
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('currentScriptEditorBinding')]
        private readonly ScriptEditorResolver $editors,

        // ----------[ Dependencies ]----------

        private readonly EditorDeadline $deadline,

    ) {}

    public static function byDeadline(CarbonImmutable $now, int $limit): self
    {
        $selection = new EditorDeadline($now, $limit);
        $context = ResolverContext::of(['selection' => $selection]);
        $readers = ResolverFactory::readersFor(self::class, $context);

        /** @var ScriptEditorResolver<Collection<int, ScriptEditor>> $editors */
        $editors = $readers['editors'];

        return new self($editors, $selection);
    }

    protected function resolveValue(): Collection
    {
        return $this->editors->dueScriptEditor($this->deadline->now, $this->deadline->limit)->resolve();
    }
}
