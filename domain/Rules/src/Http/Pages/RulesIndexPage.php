<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Rules\Http\Layouts\RulesPageLayout;
use Domain\Rules\Http\Requests\RuleIndexRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of rules alone.
 */
#[TypeScript]
#[Route('/rules', 'rules.index')]
#[PageRequest(RuleIndexRequest::class)]
final class RulesIndexPage extends RulesPageLayout {}
