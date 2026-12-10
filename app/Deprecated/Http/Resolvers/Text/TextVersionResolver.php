<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Text;

use App\Deprecated\Http\Requests\Text\TextVersionRequest;
use App\Deprecated\Records\Contracts\RecordRegistry;
use App\Deprecated\Records\Data\TextVersionSummary;
use App\Deprecated\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;
use App\Deprecated\Http\Resolvers\Text\RecordTextSource;

/**
 * The requested version of a record's text, the newest when the request names none.
 *
 * @extends AbstractResolver<TextVersionSummary>
 */
#[Scoped]
final class TextVersionResolver extends AbstractResolver
{
    public function __construct(
        private readonly TextVersionRequest $request,
        private readonly RecordTextSource $text,
        private readonly RecordRegistry $records,
    ) {}

    protected function resolveValue(): TextVersionSummary
    {
        $target = $this->records->identify($this->request->targetReference());

        return $this->text->version($target, $this->request->version());
    }
}
