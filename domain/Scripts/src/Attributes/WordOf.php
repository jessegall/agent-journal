<?php

declare(strict_types=1);

namespace Domain\Scripts\Attributes;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Reflection\Reflector;
use Attribute;

/**
 * The full name of a word of the script language: the domain it is about and its key, with the class of its values.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class WordOf
{
    /**
     * @param  class-string<Domain>  $domain
     * @param  string  $key  the last part of its name, such as TaskCreated
     * @param  class-string  $values  the class whose properties give the names and types of its values
     */
    public function __construct(public string $domain, public string $key, public string $values) {}

    /**
     * What the word says about itself.
     *
     * @param  class-string|object  $subject
     * @return self
     */
    public static function of(string|object $subject): self
    {
        return Reflector::of($subject)->attribute(self::class);
    }
}
