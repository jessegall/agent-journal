<?php

declare(strict_types=1);

namespace App\Http\Pages\Requests\Partials;

use App\Http\Components\Table\Table;
use App\Http\Pages\Requests\Resolvers\RequestTableViewResolver;
use App\Processes\Data\RequestRowData;
use App\Web\Attributes\Resolver;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class RequestTable extends Table
{
    protected const string RENDERER = 'pages/requests/partials/RequestTable';

    public function __construct(
        string $key,
        #[Resolver(RequestTableViewResolver::class)]
        public readonly RequestTableViewData $view,
    ) {
        parent::__construct($key);
    }

    /** @return list<RequestRowData> */
    public function rows(): array
    {
        return $this->view->rows;
    }
}
