<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Automation\Http\Layouts\AutomationsPageLayout;
use Domain\Automation\Http\Requests\AutomationIndexRequest;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Every automation the viewer can see across the journal.
 */
#[TypeScript]
#[Route('/automations', 'automations.index')]
#[PageRequest(AutomationIndexRequest::class)]
final class AutomationsIndexPage extends AutomationsPageLayout
{
    #[Hidden, FromContainer(AutomationIndexRequest::class)]
    public AutomationIndexRequest $request;
}
