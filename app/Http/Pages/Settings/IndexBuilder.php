<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Http\Pages\Settings\Index as SettingsPageData;
use App\Web\Creation\SurfaceContext;

use App\Http\Pages\Settings\SettingsIndex;
use App\Http\Requests\Connections\ConnectProjectRequest;
use App\Reads\PageFormRequests;
use App\Support\Layout\DeclaredLayoutData;
use App\Web\Creation\Contracts\ContextPageBuilder;
use Illuminate\Http\Request;

/**
 * The settings of every owner, for the owner of the journal, as groups in the order the settings page reads in.
 */
final readonly class IndexBuilder implements ContextPageBuilder
{
    public function __construct(private SettingsIndex $layout, private PageFormRequests $requests) {}

    public function build(SurfaceContext $context): SettingsPageData
    {
        $visit = $context->visit();

        return SettingsPageData::build()->shown($this->content($visit))->finish();
    }

    private function content(Request $visit): DeclaredLayoutData
    {
        $input = $this->requests->forVisit(ConnectProjectRequest::class, $visit);

        $isFromIntegrations = $visit->string('back')->toString() === 'integrations';

        return $this->layout->layout($input->cursors(), $visit->string('section')->toString(), $isFromIntegrations);
    }
}
