<?php

declare(strict_types=1);

namespace Domain\Profiles\Console\Commands;

use App\Deprecated\Bus\ConsoleOwner;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\Shell\Attributes\DecodesAnyJson;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Exceptions\FileMissing;
use App\Deprecated\Support\Files\Exceptions\FileUnreadable;
use Domain\Profiles\Commands\SaveProfileDraft\SaveProfileDraftCommand;
use Domain\Profiles\Dtos\DraftExpectation;
use Domain\Profiles\Exceptions\ProfileDraftRefused;
use Domain\Scripts\Data\ScriptSource;
use Illuminate\Console\Command;
use JsonException;

/**
 * @deprecated
 */
final class ImportProfileDraftCommand extends Command
{
    protected $signature = 'profile:draft-import {profile} {source} {commands} {expected}';

    protected $description = 'Save script text and command definitions from local files into a shared draft';

    public function handle(ConsoleOwner $owner, CommandBus $commands, FileService $files): int
    {
        return $owner->within(fn (): int => $this->importDraft($commands, $files));
    }

    private static function read(FileService $files, string $path): string
    {
        try {
            $contents = $files->readNamedAtMost($path, ScriptSource::BYTE_LIMIT + 1);
        } catch (FileMissing|FileUnreadable $failure) {
            throw ProfileDraftRefused::unreadable($path, $failure);
        }

        if (self::exceedsScriptSizeLimit($contents)) {
            throw ProfileDraftRefused::oversized();
        }

        return $contents;
    }

    /**
     * The command definitions in the file the user names, sent on as written for the journal to check one by one.
     *
     * @return array<string, mixed>
     */
    #[DecodesAnyJson]
    private static function readCommands(FileService $files, string $path): array
    {
        try {
            $contents = json_decode(self::read($files, $path), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $failure) {
            throw ProfileDraftRefused::unreadable($path, $failure);
        }

        if (! self::hasStructuredDraft($contents)) {
            throw ProfileDraftRefused::unreadable($path);
        }

        return $contents;
    }

    private function importDraft(CommandBus $commands, FileService $files): int
    {
        $profile = StartProfileKey::fromString((string) $this->argument('profile'));
        $expected = DraftExpectation::fromOptions([$profile->key.'='.(string) $this->argument('expected')]);
        $source = self::read($files, (string) $this->argument('source'));
        $definitions = self::readCommands($files, (string) $this->argument('commands'));

        $expectedRevision = $expected->revisionOf($profile);
        $scriptSource = ScriptSource::fromDefinitions($source, $definitions);

        $revision = $commands->run(new SaveProfileDraftCommand(
            $profile,
            expectedRevision: $expectedRevision,
            source: $scriptSource,
        ))->get();

        $this->line("{$profile}: draft revision {$revision}");

        return self::SUCCESS;
    }

    private static function exceedsScriptSizeLimit(string $contents): bool
    {
        return strlen($contents) > ScriptSource::BYTE_LIMIT;
    }

    /** @phpstan-assert-if-true array<array-key, mixed> $contents */
    private static function hasStructuredDraft(mixed $contents): bool
    {
        return is_array($contents);
    }
}
