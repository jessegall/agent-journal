<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\DomainFolder;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use App\Http\Attributes\DialogComponent;
use App\Http\Attributes\StepComponent;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A Vue component a page names for a layout to draw, such as the reader beside a list: the domain it belongs to, or none
 * for the app's own, and its path under that owner's resources/js.
 */
#[TypeScript]
final class PageComponentData extends JournalData
{
    /**
     * @param  Option<string>  $owner
     * @param  string  $path
     */
    public function __construct(
        public readonly Option $owner,
        public readonly string $path,
    ) {}

    /**
     * A component of a page's own owner, by its path from the owner's resources/js folder: the domain the page belongs
     * to, or core.
     *
     * @param  class-string  $page
     * @param  string  $path
     * @return self
     */
    public static function ofPage(string $page, string $path): self
    {
        return new self(DomainFolder::find($page), $path);
    }

    /**
     * The component an attribute of the class or of a class it extends names by its path, which belongs to the class the
     * attribute stands on; none when no class names one.
     *
     * @param  class-string  $class
     * @param  class-string<DialogComponent|StepComponent>  $attribute
     * @return Option<self>
     */
    public static function namedBy(string $class, string $attribute): Option
    {
        return Reflector::of($class)->findClassWithAttribute($attribute)->map(
            static function (Reflector $declaring) use ($attribute): self {
                $path = $declaring->attribute($attribute)->path;

                return self::ofPage($declaring->name(), $path);
            },
        );
    }
}
