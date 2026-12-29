<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Http\Responses\PageActionResponder;
use Domain\Artifacts\Commands\ChooseJournalDesignSystem\ChooseJournalDesignSystemCommand;
use Domain\Artifacts\Data\ChooseSystemData;
use Domain\Artifacts\Http\Data\ZipReportData;
use Domain\Artifacts\Http\Requests\CreateDesignSystemRequest;
use Domain\Artifacts\Support\DesignSystemImport;
use Domain\Artifacts\System\SystemZip;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Number;

/**
 * Makes a design system of a zip and goes to its page, or says what is wrong with it.
 */
final readonly class CreateDesignSystemController
{
    public function __construct(
        private SystemZip $zips,
        private DesignSystemImport $import,
        private PageActionResponder $responder,
        private UrlGenerator $urls,
        private CommandBus $commands,
    ) {}

    public function __invoke(CreateDesignSystemRequest $request): RedirectResponse
    {
        $zip = $request->zip();
        $intake = $this->zips->read($zip->getPathname());

        if (! $intake->isTaken()) {
            $size = Number::fileSize($zip->getSize());
            $report = ZipReportData::ofIntake($intake, $zip->getClientOriginalName(), $size);

            return $this->responder->backWithValue(CheckDesignSystemController::REPORT, $report);
        }

        $made = $this->import->import($intake, $request->systemTitle());

        if ($request->isDefault()) {
            $choice = ChooseSystemData::new($made->id);

            $this->commands->dispatch(new ChooseJournalDesignSystemCommand($choice));
        }

        return $this->responder->redirectWithNotice($this->urls->route('artifacts.show', $made->id), new None());
    }
}
