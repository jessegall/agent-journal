<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Pages;

use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Rules\Http\Layouts\RulesPageLayout;
use Domain\Rules\Http\Requests\RuleRequest;
use Domain\Rules\Http\Requests\RuleShowRequest;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One rule beside the list. Opening it changes nothing.
 */
#[TypeScript]
#[Route('/rules/{rule}', 'rules.show')]
#[PageRequest(RuleShowRequest::class)]
final class RuleShowPage extends RulesPageLayout
{
    use HasRecordReader;

    #[Hidden, FromContainer(RuleRequest::class)]
    public RuleRequest $request;

    #[RecordReader(RuleRequest::class)]
    public LiveProp|RecordReaderData $reader;
}
