<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Pages;

use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\Attributes\Route;
use Domain\Skills\Http\Layouts\SkillsPageLayout;
use Domain\Skills\Http\Requests\SkillRequest;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One skill beside the list. Opening it changes nothing.
 */
#[TypeScript]
#[Route('/skills/{skill}', 'skills.show')]
final class SkillShowPage extends SkillsPageLayout
{
    use HasRecordReader;

    #[Hidden, FromContainer(SkillRequest::class)]
    public SkillRequest $request;

    #[RecordReader(SkillRequest::class)]
    public ClosureLazy|RecordReaderData $reader;
}
