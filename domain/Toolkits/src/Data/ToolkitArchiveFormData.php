<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use Domain\Toolkits\Archives\ProgramArchitecture;
use Domain\Toolkits\Commands\VerifyToolkitArchive\VerifyToolkitArchiveCommand;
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
            'verificationHref' => ReaderActionAddress::withoutRecord(VerifyToolkitArchiveCommand::class),
            'platforms' => VerifyToolkitArchiveData::PLATFORMS,
            'platform' => ProgramArchitecture::hostPlatform(),
            'verification' => $archive->map(ArchiveVerificationData::fromArchive(...))->getOrElse(Optional::create()),
        ]);
    }
}
