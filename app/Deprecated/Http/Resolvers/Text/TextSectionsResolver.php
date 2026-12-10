<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Text;

use App\Deprecated\Http\Requests\Text\TextSectionsRequest;
use App\Deprecated\Records\Contracts\RecordRegistry;
use App\Deprecated\Records\Data\TextSectionPage;
use App\Deprecated\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;
use App\Deprecated\Http\Resolvers\Text\RecordTextSource;

/**
 * The page of sections of the requested record's text, after the section the request names.
 *
 * @extends AbstractResolver<TextSectionPage>
 */
#[Scoped]
final class TextSectionsResolver extends AbstractResolver
{
    public function __construct(
        private readonly TextSectionsRequest $request,
        private readonly RecordTextSource $text,
        private readonly RecordRegistry $records,
    ) {}

    protected function resolveValue(): TextSectionPage
    {
        $target = $this->records->identify($this->request->targetReference());
        $version = $this->request->version();

        return $this->text->sections($target, $version, $this->request->afterSection(), $this->request->pageSize());
    }
}
