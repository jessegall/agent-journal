<?php

declare(strict_types=1);

namespace Domain\Projects\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\Exceptions\CheckoutFileRefused;
use Throwable;

/**
 * An import in an instruction file of the project that cannot be read, named by its chain of imports.
 */
final class ImportRefused extends DomainRefusal
{
    /**
     * The imported file lies outside the folder.
     *
     * @param  list<string>  $chain
     * @return self
     */
    public static function outside(array $chain): self
    {
        return self::because($chain, __('projects.import_refused.outside'));
    }

    /**
     * The imported file is one the agent's program or the journal keeps private.
     *
     * @param  list<string>  $chain
     * @return self
     */
    public static function private(array $chain): self
    {
        return self::because($chain, __('projects.import_refused.private'));
    }

    /**
     * The imported file imports itself.
     *
     * @param  list<string>  $chain
     * @return self
     */
    public static function cycle(array $chain): self
    {
        return self::because($chain, __('projects.import_refused.cycle'));
    }

    /**
     * The imported file does not exist.
     *
     * @param  list<string>  $chain
     * @return self
     */
    public static function missing(array $chain): self
    {
        return self::because($chain, __('projects.import_refused.missing'));
    }

    /**
     * The folder refused to give the imported file, for the reason it says.
     *
     * @param  list<string>  $chain
     * @param  CheckoutFileRefused  $refusal
     * @return self
     */
    public static function unreadable(array $chain, CheckoutFileRefused $refusal): self
    {
        return self::because($chain, $refusal->getMessage(), new Some($refusal));
    }

    /**
     * The refusal of the import for the reason.
     *
     * @param  list<string>  $chain
     * @param  string  $reason
     * @param  Option<Throwable>  $cause
     * @return self
     */
    private static function because(array $chain, string $reason, Option $cause = new None()): self
    {
        return new self('project.import_refused', __('projects.import_refused.because', [
            'chain' => implode(' → ', $chain),
            'reason' => $reason,
        ]), new None(), $cause);
    }
}
