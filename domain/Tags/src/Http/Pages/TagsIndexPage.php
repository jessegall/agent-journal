<?php

declare(strict_types=1);

namespace Domain\Tags\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Tags\Http\Layouts\TagsPageLayout;
use Domain\Tags\Http\Requests\TagIndexRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of tags alone.
 */
#[TypeScript]
#[Route('/tags', 'tags.index')]
#[PageRequest(TagIndexRequest::class)]
final class TagsIndexPage extends TagsPageLayout {}
