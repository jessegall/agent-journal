<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Reports;

use App\Http\Components\Record\RecordPage;
use App\Web\Attributes\RecordScoped;
use App\Web\Creation\Buildable;
use Domain\Documents\Http\Pages\Reports\ShowFields as ReportPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[RecordScoped('report')]
final class Show extends RecordPage
{
    /** @use Buildable<ReportPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Report';

    protected const string FIELDS = ReportPageDataFields::class;
}
