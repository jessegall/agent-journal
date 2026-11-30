<?php

declare(strict_types=1);

namespace Tests\Fixtures\Web\Types;

use App\Http\Components\Record\RecordPage;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class BookRecordPage extends RecordPage {}
