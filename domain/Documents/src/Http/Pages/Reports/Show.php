<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Reports;

use App\Http\Components\Record\RecordPage;
use Domain\Documents\Http\Pages\Reports\ShowFields as ReportPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Web\Attributes\RecordScoped;
use App\Web\Creation\Buildable;

#[RecordScoped('report')]
#[TypeScript]
final class Show extends RecordPage
{
    /** @use Buildable<ReportPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Report';

    protected const string FIELDS = ReportPageDataFields::class;
}
