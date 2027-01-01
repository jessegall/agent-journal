<?php

declare(strict_types=1);

namespace Domain\Toolkits\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\Toolkits\Data\FrozenEntryData;

/**
 * A change to the toolkit catalogue that was refused, with what to do instead.
 */
final class ToolkitRefused extends DomainRefusal
{
    /**
     * Refuses a change to an entry that ships with the journal.
     */
    public static function shipped(): self
    {
        return new self('toolkit.shipped', __('toolkits.refused.shipped'));
    }

    /**
     * Refuses a program allowed by someone who is no user.
     */
    public static function notAllowedByUser(): self
    {
        return new self('toolkit.not_allowed_by_user', __('toolkits.refused.not_allowed_by_user'));
    }

    /**
     * Refuses a program for an agent the user who allowed it may not change.
     */
    public static function mayNotChangeAgent(): self
    {
        return new self('toolkit.may_not_change_agent', __('toolkits.refused.may_not_change_agent'));
    }

    /**
     * Refuses a program the journal's own catalogue does not hold.
     */
    public static function notInCatalogue(string $program): self
    {
        return new self('toolkit.not_in_catalogue', __('toolkits.refused.not_in_catalogue', ['key' => $program]));
    }

    /**
     * Refuses a program for an agent that works on a user's machine, where no image is used.
     */
    public static function agentOnMachine(): self
    {
        return new self('toolkit.agent_on_machine', __('toolkits.refused.agent_on_machine'));
    }

    /**
     * Refuses to build an image without toolkits.
     */
    public static function emptyImage(): self
    {
        return new self('toolkit.empty_image', __('toolkits.refused.empty_image'));
    }

    /**
     * Refuses a change to an archived entry.
     */
    public static function archived(): self
    {
        return new self('toolkit.archived', __('toolkits.refused.archived'));
    }

    /**
     * Refuses a change made from a version older than the entry's.
     */
    public static function stale(): self
    {
        return new self('toolkit.stale', __('toolkits.refused.stale'));
    }

    /**
     * Refuses a start on an image that could not be built.
     */
    public static function buildFailed(string $toolkits): self
    {
        return new self('toolkit.build_failed', __('toolkits.refused.build_failed', ['toolkits' => $toolkits]));
    }

    /**
     * Refuses a start on an image whose build was interrupted again after the start had it queued once more.
     */
    public static function buildInterrupted(string $toolkits): self
    {
        $message = __('toolkits.refused.build_interrupted', ['toolkits' => $toolkits]);

        return new self('toolkit.build_interrupted', $message);
    }

    /**
     * Refuses to archive an entry kits or tools still name, naming the first of them.
     *
     * @param  int  $count
     * @param  list<string>  $firstBlockers
     * @return self
     */
    public static function inUse(int $count, array $firstBlockers): self
    {
        $names = implode(', ', $firstBlockers);

        return new self('toolkit.in_use', trans_choice('toolkits.refused.in_use', $count, ['names' => $names]));
    }

    /**
     * Refuses to start an agent on an image without a good build.
     */
    public static function imageNotBuilt(string $name): self
    {
        return new self(
            'toolkit.image_not_built',
            __('toolkits.refused.image_not_built', ['name' => $name]),
            nextStep: __('toolkits.prompts.refused.image_not_built'),
        );
    }

    /**
     * Refuses to delete an image profiles still pick, naming them.
     *
     * @param  list<string>  $users
     * @return self
     */
    public static function imageInUse(array $users): self
    {
        $names = implode(', ', $users);
        $text = trans_choice('toolkits.refused.image_in_use', count($users), ['names' => $names]);

        return new self('toolkit.image_in_use', $text);
    }

    /**
     * Refuses a new entry under a key that is taken, also by an archived entry.
     */
    public static function keyTaken(string $key): self
    {
        return new self('toolkit.key_taken', __('toolkits.refused.key_taken', ['key' => $key]));
    }

    /**
     * Refuses a change whose review no longer matches the one its author saw.
     */
    public static function previewChanged(): self
    {
        return new self('toolkit.preview_changed', __('toolkits.refused.preview_changed'));
    }

    /**
     * Refuses a tool copy that does not give a new name to every program, and only to those.
     */
    public static function exports(): self
    {
        return new self('toolkit.exports', __('toolkits.refused.exports'));
    }

    /**
     * Refuses a copy of an install step whose files cannot move to another folder.
     */
    public static function notRelocatable(): self
    {
        return new self('toolkit.not_relocatable', __('toolkits.refused.not_relocatable'));
    }

    /**
     * Refuses a release that ships a key a local entry already holds.
     */
    public static function catalogueCollision(string $key): self
    {
        return new self('toolkit.catalogue_collision', __('toolkits.refused.catalogue_collision', ['key' => $key]));
    }

    /**
     * Refuses a release whose catalogue names an entry out of order or whose step files do not match their digest.
     */
    public static function catalogueDamaged(string $key): self
    {
        return new self('toolkit.catalogue_damaged', __('toolkits.refused.catalogue_damaged', ['key' => $key]));
    }

    /**
     * Refuses a release change to an entry that does not ship with the journal.
     */
    public static function notShipped(): self
    {
        return new self('toolkit.not_shipped', __('toolkits.refused.not_shipped'));
    }

    /**
     * Refuses to run Dockerfile lines that no person wrote and no user approved.
     *
     * @param  list<FrozenEntryData>  $steps
     * @return self
     */
    public static function linesUnapproved(array $steps): self
    {
        $names = implode(', ', array_map(static fn (FrozenEntryData $step): string => $step->name, $steps));

        return new self('toolkit.lines_unapproved', __('toolkits.refused.lines_unapproved', ['tools' => $names]));
    }

    /**
     * Refuses Dockerfile lines with an instruction that does more than add to the image.
     */
    public static function instruction(string $name): self
    {
        return new self('toolkit.instruction', __('toolkits.refused.instruction', ['instruction' => $name]));
    }

    /**
     * Refuses to retry a build whose image every check passed.
     */
    public static function buildReady(): self
    {
        return new self('toolkit.build_ready', __('toolkits.refused.build_ready'));
    }

    /**
     * Refuses a new revision of a tool or an install step, which only a toolkit gets from what goes in it.
     */
    public static function notToolkit(): self
    {
        return new self('toolkit.not_toolkit', __('toolkits.refused.not_toolkit'));
    }

    /**
     * Refuses to change a toolkit as a tool of Dockerfile lines when it is not one made here.
     */
    public static function notCustomTool(): self
    {
        return new self('toolkit.not_custom_tool', __('toolkits.refused.not_custom_tool'));
    }

    /**
     * Refuses a program another tool of the catalogue already offers.
     */
    public static function programTaken(string $name, string $owner): self
    {
        return new self('toolkit.program_taken', __('toolkits.refused.program_taken', [
            'name' => $name,
            'owner' => $owner,
        ]));
    }

    /**
     * Refuses a definition that does not hold exactly the keys of its type.
     */
    public static function definitionKeys(): self
    {
        return new self('toolkit.definition_keys', __('toolkits.refused.definition_keys'));
    }

    /**
     * Refuses a kit that reaches itself again along the path.
     *
     * @param  list<string>  $path
     * @param  string  $key
     * @return self
     */
    public static function cycle(array $path, string $key): self
    {
        return new self('toolkit.cycle', __('toolkits.refused.cycle', ['path' => self::pathOf([...$path, $key])]));
    }

    /**
     * Refuses a pin the catalogue does not hold, or holds archived.
     *
     * @param  list<string>  $path
     * @param  string  $pin
     * @return self
     */
    public static function missing(array $path, string $pin): self
    {
        return new self('toolkit.missing', __('toolkits.refused.missing', ['path' => self::pathOf([...$path, $pin])]));
    }

    /**
     * Refuses an entry of a type its parent may not name.
     *
     * @param  list<string>  $path
     * @param  string  $pin
     * @return self
     */
    public static function wrongType(array $path, string $pin): self
    {
        $where = self::pathOf([...$path, $pin]);

        return new self('toolkit.wrong_type', __('toolkits.refused.wrong_type', ['path' => $where]));
    }

    /**
     * Refuses two versions of one entry in one choice.
     */
    public static function mixedVersions(string $key, int $first, int $second): self
    {
        return new self('toolkit.mixed_versions', __('toolkits.refused.mixed_versions', [
            'key' => $key,
            'first' => $first,
            'second' => $second,
        ]));
    }

    /**
     * Refuses a choice deeper, wider or with more links than the catalogue allows.
     *
     * @param  list<string>  $path
     * @return self
     */
    public static function tooLarge(array $path): self
    {
        return new self('toolkit.too_large', __('toolkits.refused.too_large', ['path' => self::pathOf($path)]));
    }

    /**
     * Refuses a program name that cannot be a command, or that the agent's image already holds.
     */
    public static function programName(string $name): self
    {
        return new self('toolkit.program_name', __('toolkits.refused.program_name', ['name' => $name]));
    }

    /**
     * Refuses a tool that offers a program its install step does not have, or renames one the agent image holds.
     */
    public static function programMissing(string $name, string $program, string $step): self
    {
        return new self('toolkit.program_missing', __('toolkits.refused.program_missing', [
            'name' => $name,
            'program' => $program,
            'step' => $step,
        ]));
    }

    /**
     * Refuses a program two tools of one choice offer.
     */
    public static function programTwice(string $name, string $first, string $second): self
    {
        return new self('toolkit.program_twice', __('toolkits.refused.program_twice', [
            'name' => $name,
            'first' => $first,
            'second' => $second,
        ]));
    }

    /**
     * Refuses a tool argument longer than its limit or holding a control character.
     */
    public static function argument(string $pin): self
    {
        return new self('toolkit.argument', __('toolkits.refused.argument', ['pin' => $pin]));
    }

    /**
     * Refuses a choice whose install steps share no platform.
     */
    public static function platforms(): self
    {
        return new self('toolkit.platforms', __('toolkits.refused.platforms'));
    }

    /**
     * The path as the refusal names it, such as web-dev@1 > search@2 > rg@1.
     *
     * @param  list<string>  $path
     * @return string
     */
    private static function pathOf(array $path): string
    {
        return implode(' > ', $path);
    }

    /**
     * Refuses an agent's change of an image or toolkit in use, beyond adding built-in toolkits.
     */
    public static function inUseByAgents(): self
    {
        return new self('toolkit.in_use_by_agents', __('toolkits.refused.in_use_by_agents'));
    }

    /**
     * Refuses lines of an agent that no user approved.
     */
    public static function needsApproval(): self
    {
        return new self('toolkit.needs_approval', __('toolkits.refused.needs_approval'));
    }

    /**
     * Refuses a proposal once the agent has too many that wait.
     */
    public static function tooManyProposals(int $limit): self
    {
        return new self('toolkit.too_many_proposals', __('toolkits.refused.too_many_proposals', ['limit' => $limit]));
    }

    /**
     * Refuses to decide a proposal again.
     */
    public static function proposalDecided(): self
    {
        return new self('toolkit.proposal_decided', __('toolkits.refused.proposal_decided'));
    }

    /**
     * Refuses to approve a proposal whose image or toolkit changed since it was made.
     */
    public static function proposalChanged(): self
    {
        return new self('toolkit.proposal_changed', __('toolkits.refused.proposal_changed'));
    }
}
