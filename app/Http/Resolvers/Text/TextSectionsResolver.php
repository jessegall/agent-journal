<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Text;

use App\Http\Requests\Text\TextSectionsRequest;
use App\Records\Contracts\RecordRepository;
use App\Records\Data\TextSectionPage;
use App\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;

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
        private readonly RecordRepository $records,
    ) {}

    protected function resolveValue(): TextSectionPage
    {
        $target = $this->records->identify($this->request->targetReference());
        $version = $this->request->version();

        return $this->text->sections($target, $version, $this->request->afterSection(), $this->request->pageSize());
    }
}
