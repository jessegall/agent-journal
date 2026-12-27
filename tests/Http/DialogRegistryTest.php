<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Reflection\Reflector;
use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\Contracts\PageDialog;
use App\Http\Dialogs\DialogRegistry;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DialogRegistry::class)]
final class DialogRegistryTest extends EngineTestCase
{
    public function test_every_dialog_is_named_by_a_class_the_registry_reads(): void
    {
        $registry = $this->app->make(DialogRegistry::class);
        $dialogs = array_values(array_filter(self::dialogClasses(), self::isOpened(...)));

        $this->assertNotEmpty($dialogs);

        $lost = array_filter($dialogs, static function (string $dialog) use ($registry): bool {
            try {
                return $registry->findOrFail(DialogReferenceData::to($dialog)->key) !== $dialog;
            } catch (NotFoundHttpException) {
                return true;
            }
        });

        $this->assertSame([], array_values($lost));
    }

    /**
     * The classes of the app and the domains that are named as a dialog.
     *
     * @return list<class-string>
     */
    private static function dialogClasses(): array
    {
        $classes = array_keys(require base_path('vendor/composer/autoload_classmap.php'));

        return array_values(preg_grep('/^(App|Domain)\\\\(?!.*\\\\Tests\\\\).*Dialog$/', $classes));
    }

    /**
     * Whether the class is a dialog a page opens.
     *
     * @param  class-string  $class
     * @return bool
     */
    private static function isOpened(string $class): bool
    {
        return Reflector::isStrictSubtype($class, PageDialog::class) && ! Reflector::of($class)->isAbstract();
    }
}
