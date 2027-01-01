<?php

declare(strict_types=1);

namespace Domain\Artifacts\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\Artifacts\Enums\RulesFault;
use Domain\Artifacts\Enums\TokensFault;
use Domain\Artifacts\System\RulesText;
use Domain\Artifacts\System\SystemTokens;
use Illuminate\Support\Number;

/**
 * Thrown when a change of an artifact is refused.
 */
final class ArtifactRefused extends DomainRefusal
{
    /**
     * The refusal for a publish on a version that is no longer the newest, with who was first and what changed.
     *
     * @param  string  $name
     * @param  int  $version
     * @param  list<string>  $changed
     * @return self
     */
    public static function changedMeanwhile(string $name, int $version, array $changed): self
    {
        return new self('artifact.changed_meanwhile', __('artifacts.refused.changed_meanwhile', [
            'name' => $name,
            'version' => $version,
            'files' => implode(', ', $changed),
        ]));
    }

    /**
     * The refusal of screenshots of an artifact the actor may not read or that is not there.
     */
    public static function notReadable(): self
    {
        return new self('artifact.not_readable', __('core.policy.unavailable'));
    }

    /**
     * The refusal of screenshots while the screens are still being made.
     */
    public static function stillBeingMade(): self
    {
        return new self('artifact.still_being_made', __('artifacts.refused.still_being_made'));
    }

    /**
     * The refusal of screenshots of an artifact, or a screen, that shows nothing.
     */
    public static function nothingToShow(): self
    {
        return new self('artifact.nothing_to_show', __('artifacts.refused.nothing_to_show'));
    }

    /**
     * The refusal for an agent that shares an artifact a file of a chat is in.
     */
    public static function sharedByPersonOnly(string $name): self
    {
        return new self('artifact.shared_by_person_only', __('artifacts.refused.shared_by_person_only', [
            'name' => $name,
        ]));
    }

    /**
     * The refusal for a file of a chat in an artifact that is shared already.
     */
    public static function sharedTakesNoChatFile(string $path, string $name): self
    {
        return new self('artifact.shared_takes_no_chat_file', __('artifacts.refused.shared_takes_no_chat_file', [
            'path' => $path,
            'name' => $name,
        ]));
    }

    /**
     * The refusal for a version the artifact does not have, or no longer keeps.
     */
    public static function versionMissing(int $version): self
    {
        return new self('artifact.version_missing', __('artifacts.refused.version_missing', ['version' => $version]));
    }

    /**
     * The refusal for a name an artifact does not take.
     */
    public static function name(string $path): self
    {
        return new self('artifact.name', __('artifacts.refused.name', ['path' => $path]));
    }

    /**
     * The refusal for a picture, as a screen draws its own.
     */
    public static function picture(string $path): self
    {
        return new self('artifact.picture', __('artifacts.refused.picture', ['path' => $path]));
    }

    /**
     * The refusal for rules of a design system that are not taken.
     */
    public static function systemRules(RulesFault $fault): self
    {
        return new self("artifact.rules_{$fault->value}", __("artifacts.refused.rules_{$fault->value}", [
            'size' => Number::fileSize(RulesText::BYTE_LIMIT),
            'lines' => RulesText::LINE_LIMIT,
        ]));
    }

    /**
     * The refusal for values of a design system that are not taken.
     */
    public static function systemTokens(TokensFault $fault): self
    {
        return new self("artifact.tokens_{$fault->value}", __("artifacts.refused.tokens_{$fault->value}", [
            'size' => Number::fileSize(SystemTokens::BYTE_LIMIT),
            'groups' => SystemTokens::GROUPS_LIMIT,
            'themes' => SystemTokens::THEME_LIMIT,
        ]));
    }

    /**
     * The refusal for a stylesheet of a design system that has too many parts to be read.
     */
    public static function systemBundle(string $path): self
    {
        return new self('artifact.bundle_too_complex', __('artifacts.refused.bundle_too_complex', ['path' => $path]));
    }

    /**
     * The refusal for an archive inside a design system.
     */
    public static function archive(string $path): self
    {
        return new self('artifact.archive', __('artifacts.refused.archive', ['path' => $path]));
    }

    /**
     * The refusal for a design system that would lack a file it needs.
     */
    public static function systemFileMissing(string $path): self
    {
        return new self('artifact.system_file_missing', __('artifacts.refused.system_file_missing', ['path' => $path]));
    }

    /**
     * The refusal for a design system that is named and nobody chose.
     */
    public static function systemNotChosen(): self
    {
        return new self('artifact.system_not_chosen', __('artifacts.refused.system_not_chosen'));
    }

    /**
     * The refusal for a design system that is to be drawn with a design system.
     */
    public static function systemTakesNone(): self
    {
        return new self('artifact.system_takes_none', __('artifacts.refused.system_takes_none'));
    }

    /**
     * The refusal for the parts of a design system that no yes, or no work of the actor, opens.
     */
    public static function systemClosed(): self
    {
        return new self('artifact.system_closed', __('artifacts.refused.system_closed'));
    }

    /**
     * The refusal for another version of a design system than the one in use.
     */
    public static function onlyVersion(int $version): self
    {
        return new self('artifact.only_version', __('artifacts.refused.only_version', ['version' => $version]));
    }

    /**
     * The refusal for a choice of what is no design system the person may see.
     */
    public static function noSystem(): self
    {
        return new self('artifact.no_system', __('artifacts.refused.no_system'));
    }

    /**
     * The refusal for a choice by an actor who may not choose there.
     */
    public static function mayNotChoose(): self
    {
        return new self('artifact.may_not_choose', __('artifacts.refused.may_not_choose'));
    }

    /**
     * The refusal to use a version of a design system that is no longer its newest.
     */
    public static function newerVersion(int $version): self
    {
        return new self('artifact.newer_version', __('artifacts.refused.newer_version', ['version' => $version]));
    }

    /**
     * The refusal for a yes on a design system the person chose nowhere, or for another version.
     */
    public static function notYourSystem(): self
    {
        return new self('artifact.not_your_system', __('artifacts.refused.not_your_system'));
    }

    /**
     * The refusal for a design system an agent would make.
     */
    public static function systemByPersonOnly(): self
    {
        return new self('artifact.system_by_person_only', __('artifacts.refused.system_by_person_only'));
    }

    /**
     * The refusal for a font file that is no WOFF2 font.
     */
    public static function font(string $path): self
    {
        return new self('artifact.font', __('artifacts.refused.font', ['path' => $path]));
    }

    /**
     * The refusal for a name that is given twice, or both given and removed.
     */
    public static function twice(string $path): self
    {
        return new self('artifact.twice', __('artifacts.refused.twice', ['path' => $path]));
    }

    /**
     * The refusal for a file given no content, or more than one.
     */
    public static function oneContent(string $path): self
    {
        return new self('artifact.one_content', __('artifacts.refused.one_content', ['path' => $path]));
    }

    /**
     * The refusal for old words that do not stand exactly once in the file.
     */
    public static function oldWords(string $path, int $found): self
    {
        return new self('artifact.old_words', __('artifacts.refused.old_words', [
            'path' => $path,
            'count' => $found,
        ]));
    }

    /**
     * The refusal for a change of a file the version does not have.
     */
    public static function fileMissing(string $path): self
    {
        return new self('artifact.file_missing', __('artifacts.refused.file_missing', ['path' => $path]));
    }

    /**
     * The refusal for an upload that is gone, or of a chat the actor may not read.
     */
    public static function uploadMissing(string $path): self
    {
        return new self('artifact.upload_missing', __('artifacts.refused.upload_missing', ['path' => $path]));
    }

    /**
     * The refusal for a file that grew past its limit, with how many bytes of it were written.
     */
    public static function fileTooLarge(string $path, int $limit, int $written): self
    {
        return new self('artifact.file_too_large', __('artifacts.refused.file_too_large', [
            'path' => $path,
            'limit' => $limit,
            'written' => $written,
        ]));
    }

    /**
     * The refusal for more text in one call than it takes.
     */
    public static function callTooLarge(int $limit): self
    {
        return new self('artifact.call_too_large', __('artifacts.refused.call_too_large', ['limit' => $limit]));
    }

    /**
     * The refusal for more text in one answer than it takes.
     */
    public static function readTooLarge(int $limit): self
    {
        return new self('artifact.read_too_large', __('artifacts.refused.read_too_large', ['limit' => $limit]));
    }

    /**
     * The refusal for more changes of words to one file than a call takes.
     */
    public static function tooManyEdits(string $path, int $limit): self
    {
        return new self('artifact.too_many_edits', __('artifacts.refused.too_many_edits', [
            'path' => $path,
            'limit' => $limit,
        ]));
    }

    /**
     * The refusal for an index larger than it may be.
     */
    public static function indexTooLarge(int $limit): self
    {
        return new self('artifact.index_too_large', __('artifacts.refused.index_too_large', ['limit' => $limit]));
    }

    /**
     * The refusal for an index with more rows than it takes.
     */
    public static function tooManyRows(int $limit): self
    {
        return new self('artifact.too_many_rows', __('artifacts.refused.too_many_rows', ['limit' => $limit]));
    }

    /**
     * The refusal for a note of a row longer than it holds.
     */
    public static function noteTooLong(int $limit): self
    {
        return new self('artifact.note_too_long', __('artifacts.refused.note_too_long', ['limit' => $limit]));
    }

    /**
     * The refusal for a version with more files than it takes.
     */
    public static function tooManyFiles(int $limit): self
    {
        return new self('artifact.too_many_files', __('artifacts.refused.too_many_files', ['limit' => $limit]));
    }

    /**
     * The refusal for a version with more screens than it takes.
     */
    public static function tooManyScreens(int $limit): self
    {
        return new self('artifact.too_many_screens', __('artifacts.refused.too_many_screens', ['limit' => $limit]));
    }

    /**
     * The refusal for a version that holds more bytes than it takes.
     */
    public static function versionTooLarge(int $limit): self
    {
        return new self('artifact.version_too_large', __('artifacts.refused.version_too_large', ['limit' => $limit]));
    }

    /**
     * The refusal for a file that no longer fits the room of all artifacts.
     */
    public static function roomFull(int $megabytes): self
    {
        return new self('artifact.room_full', __('artifacts.refused.room_full', ['megabytes' => $megabytes]));
    }

    /**
     * The refusal for a file that no longer fits the share one agent has of the room.
     */
    public static function actorRoomFull(int $megabytes): self
    {
        return new self('artifact.actor_room_full', __('artifacts.refused.actor_room_full', [
            'megabytes' => $megabytes,
        ]));
    }

    /**
     * The refusal for a file that was held longer than room is kept for it.
     */
    public static function expired(string $path): self
    {
        return new self('artifact.expired', __('artifacts.refused.expired', ['path' => $path]));
    }

    /**
     * The refusal for a version without an index that names a screen.
     */
    public static function index(): self
    {
        return new self('artifact.index', __('artifacts.refused.index'));
    }

    /**
     * The refusal for a screen the index names twice.
     */
    public static function screenTwice(string $screen): self
    {
        return new self('artifact.screen_twice', __('artifacts.refused.screen_twice', ['screen' => $screen]));
    }

    /**
     * The refusal for a size that is no name of one and not two numbers.
     */
    public static function screenSize(string $screen): self
    {
        return new self('artifact.screen_size', __('artifacts.refused.screen_size', ['screen' => $screen]));
    }

    /**
     * The refusal for a screen the index names that the version has no file for.
     */
    public static function screenMissing(string $screen): self
    {
        return new self('artifact.screen_missing', __('artifacts.refused.screen_missing', ['screen' => $screen]));
    }

    /**
     * The refusal for a link to a screen the index does not name, with the names there are.
     *
     * @param  string  $path
     * @param  string  $screen
     * @param  list<string>  $screens
     * @return self
     */
    public static function linkToNoScreen(string $path, string $screen, array $screens): self
    {
        return new self('artifact.link_to_no_screen', __('artifacts.refused.link_to_no_screen', [
            'path' => $path,
            'screen' => $screen,
            'screens' => implode(', ', $screens),
        ]));
    }

    /**
     * The refusal for a link to an artifact there is none of for the writer.
     */
    public static function linkToNoArtifact(string $path, string $link): self
    {
        return new self('artifact.link_to_no_artifact', __('artifacts.refused.link_to_no_artifact', [
            'path' => $path,
            'link' => $link,
        ]));
    }

    /**
     * The refusal for a version that links to more artifacts than it may.
     */
    public static function tooManyArtifactLinks(int $limit): self
    {
        return new self('artifact.too_many_artifact_links', __('artifacts.refused.too_many_artifact_links', [
            'limit' => $limit,
        ]));
    }

    /**
     * The refusal for a report with more than one screen.
     */
    public static function reportScreens(): self
    {
        return new self('artifact.report_screens', __('artifacts.refused.report_screens'));
    }

    /**
     * A screen is marked as worked on that the artifact does not have.
     *
     * @param  string  $name
     * @param  list<string>  $screens
     * @return self
     */
    public static function markedNoScreen(string $name, array $screens): self
    {
        return new self('artifact.marked_no_screen', __('artifacts.refused.marked_no_screen', [
            'screen' => $name,
            'screens' => implode(', ', $screens),
        ]));
    }
}
