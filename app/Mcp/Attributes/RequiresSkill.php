<?php

declare(strict_types=1);

namespace App\Mcp\Attributes;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\Reflector;
use Attribute;

/**
 * Has an agent read a skill the journal ships before it uses the tool, or any tool of the base class it stands on. It
 * goes on tools that make or change something; one that only reads needs no skill.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class RequiresSkill
{
    /**
     * @param  string  $key  the folder of the skill, such as documents
     */
    public function __construct(public string $key) {}

    /**
     * The key of the skill the tool requires, by itself or by a class it extends; none for a tool that requires none.
     *
     * @param  class-string  $class
     * @return Option<string>
     */
    public static function keyOf(string $class): Option
    {
        foreach ([$class, ...array_values(class_parents($class))] as $name) {
            foreach (Reflector::of($name)->findAttribute(self::class) as $required) {
                return new Some($required->key);
            }
        }

        return None::create();
    }
}
