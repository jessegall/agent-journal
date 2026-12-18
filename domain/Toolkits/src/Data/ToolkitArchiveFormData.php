<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Data\PageDialogData;
use Domain\Toolkits\Archives\ProgramArchitecture;
use Domain\Toolkits\Commands\CheckToolkitArchive\VerifyToolkitArchiveCommand;
use Domain\Toolkits\Http\Pages\ToolkitsIndexPage;
use Domain\Toolkits\Models\ToolkitArchive;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the dialog that makes tools of a release archive shows: the platforms there are, the one this journal runs on, and
 * the last archive the viewer had checked and did not save.
 */
#[TypeScript]
final class ToolkitArchiveFormData extends JournalData
{
    /**
     * The name.
     */
    public const string NAME = 'toolkits.archive';

    /**
     * @param  string  $verificationHref
     * @param  list<string>  $platforms
     * @param  string  $platform
     * @param  ArchiveVerificationData|Optional  $verification
     */
    public function __construct(
        public readonly string $verificationHref,
        public readonly array $platforms,
        public readonly string $platform,
        public readonly ArchiveVerificationData|Optional $verification,
    ) {}

    /**
     * The dialog with the archive in it, or blank when there is none.
     *
     * @param  Option<ToolkitArchive>  $archive
     * @return self
     */
    public static function startingWith(Option $archive): self
    {
        return self::from([
            'verificationHref' => ReaderActionAddress::withoutRecord(VerifyToolkitArchiveCommand::class, ['notice' => '']),
            'platforms' => VerifyToolkitArchiveData::PLATFORMS,
            'platform' => ProgramArchitecture::hostPlatform(),
            'verification' => $archive->map(ArchiveVerificationData::fromArchive(...))->getOrElse(Optional::create()),
        ]);
    }

    /**
     * The action that opens the dialog.
     */
    public static function action(): PageActionData
    {
        return PageActionData::dialog(__('toolkits.actions.archive'), self::NAME);
    }

    /**
     * The dialog as a page of the toolkits declares it.
     */
    public static function dialog(): PageDialogData
    {
        return PageDialogData::onPage(ToolkitsIndexPage::class, 'components/dialog/ToolkitArchiveDialog', self::NAME, []);
    }
}
