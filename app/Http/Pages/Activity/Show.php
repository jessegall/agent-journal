<?php

declare(strict_types=1);

namespace App\Http\Pages\Activity;

use App\Events\Web\AgentActivityChanged;
use App\Http\Components\Page\RecipePage;
use App\Http\Pages\Activity\ShowFields as ActivityPageDataFields;
use App\Web\Attributes\Live;
use App\Web\Creation\Buildable;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[Live([AgentActivityChanged::class])]
final class Show extends RecipePage
{
    /**
     * @use Buildable<ActivityPageDataFields>
     */
    use Buildable;

    protected const string TITLE = 'Activity';

    protected const string FIELDS = ActivityPageDataFields::class;
}
