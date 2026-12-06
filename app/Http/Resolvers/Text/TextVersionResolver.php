<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Text;

use App\Http\Pages\Resolver;
use App\Http\Requests\Text\TextVersionRequest;
use App\Records\Contracts\RecordRepository;
use App\Records\Data\TextVersionSummary;
use Illuminate\Container\Attributes\Scoped;

/**
 * The requested version of a record's text, the newest when the request names none.
 *
 * @extends Resolver<TextVersionSummary>
 */
#[Scoped]
final class TextVersionResolver extends Resolver
{
    public function __construct(
        private readonly TextVersionRequest $request,
        private readonly TextRepository $text,
        private readonly RecordRepository $records,
    ) {}

    protected function resolveValue(): TextVersionSummary
    {
        $target = $this->records->identify($this->request->targetReference());

        return $this->text->version($target, $this->request->version());
    }
}
