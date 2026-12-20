<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Throwable;

/**
 * Thrown when a spec cannot be read into a service.
 */
final class SpecificationRefused extends DomainRefusal
{
    /**
     * The form field of the spec.
     */
    private const string SPECIFICATION = 'spec';

    /**
     * A text that is neither JSON nor YAML, or that is nested too deeply.
     *
     * @param  Option<Throwable>|Throwable  $cause
     * @return self
     */
    public static function unreadable(Option|Throwable $cause = new None()): self
    {
        return new self('spec.unreadable', __('integrations.spec_refused.unreadable'), self::SPECIFICATION, previous: $cause);
    }

    /**
     * A text that is no OpenAPI 3 or Swagger 2 spec with paths.
     */
    public static function unsupportedVersion(): self
    {
        return new self('spec.version', __('integrations.spec_refused.version'), self::SPECIFICATION);
    }

    /**
     * A spec that does not say at which https address its service answers.
     */
    public static function withoutAddress(): self
    {
        return new self('spec.address', __('integrations.spec_refused.address'), 'address');
    }

    /**
     * A spec with more actions than are read.
     */
    public static function tooManyActions(int $limit): self
    {
        return new self('spec.actions', __('integrations.spec_refused.actions', ['limit' => $limit]), self::SPECIFICATION);
    }

    /**
     * A spec of more bytes than are read.
     */
    public static function tooLarge(): self
    {
        return new self('spec.size', __('integrations.spec_refused.size'), self::SPECIFICATION);
    }

    /**
     * An address the spec cannot be read from: it does not answer with one, or not with a text that is small enough.
     *
     * @param  Option<Throwable>|Throwable  $cause
     * @return self
     */
    public static function unreachable(Option|Throwable $cause = new None()): self
    {
        return new self('spec.unreachable', __('integrations.spec_refused.unreachable'), self::SPECIFICATION, previous: $cause);
    }
}
