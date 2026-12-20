<?php

declare(strict_types=1);

namespace Domain\Scripts\Attributes;

use App\Engine\Domains\RootModel;
use App\Engine\Reflection\Reflector;
use Attribute;

/**
 * The kind of record scripts belong to through a binding.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class BindsRecord
{
    /**
     * @param  class-string<RootModel>  $record
     */
    public function __construct(public string $record) {}

    /**
     * The kind of record the binding is for.
     *
     * @param  class-string|object  $subject
     * @return self
     */
    public static function of(string|object $subject): self
    {
        return Reflector::of($subject)->attribute(self::class);
    }
}
