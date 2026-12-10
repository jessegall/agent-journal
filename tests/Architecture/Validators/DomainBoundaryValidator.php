<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use App\Domains\DomainRegistry;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Support\BoundaryRootList;
use Tests\Architecture\Support\BoundaryValidator;
use Tests\Architecture\Support\CompositionSite;
use Tests\Architecture\Support\NamesUsedAnywhere;
use Tests\Architecture\Support\NameUse;
use Tests\Architecture\Support\ProjectRootList;
use Tests\Architecture\Support\Violation;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every domain uses only its own code, App\Domain, App\Core, outside code and the domains it declares, and core uses
 * no domain. The code roots, Core's and every package's routes and seeders and the Core migrations are judged by the
 * boundary rules; the composition files name only what they compose.
 *
 * @extends ArchitectureValidator<NameUse>
 */
final readonly class DomainBoundaryValidator extends ArchitectureValidator
{
    /**
     * The folders of Core outside its code roots that the boundary check also owns.
     */
    private const array CORE_FOLDERS = ['routes', 'database/seeders', 'database/migrations'];

    /**
     * The folders beside a package's src that the boundary check also owns.
     */
    private const array PACKAGE_FOLDERS = ['routes', 'database/seeders'];

    private ProjectRootList $roots;

    private NamesUsedAnywhere $names;

    public function __construct()
    {
        $this->roots = ProjectRootList::fromComposer(base_path('composer.json'));
        $this->names = new NamesUsedAnywhere($this->roots);
    }

    public function key(): string
    {
        return 'domain-boundary:1-'.$this->names->key();
    }

    public function paths(): array
    {
        $core = array_map(base_path(...), self::CORE_FOLDERS);
        $packages = array_map(self::packageFolders(...), self::PACKAGE_FOLDERS);

        return array_values(array_unique([
            ...parent::paths(),
            ...$core,
            ...array_merge([], ...$packages),
            ...CompositionSite::files(base_path()),
        ]));
    }

    public function collect(ParsedFile $file): array
    {
        return $this->names->collect($file);
    }

    /**
     * The boundary violations of the files' names, and the composition files' own.
     *
     * @param  array<string, list<NameUse>>  $facts
     * @return list<Violation>
     */
    public function validate(array $facts): array
    {
        $entries = DomainRegistry::from(DomainRegistry::installedClasses(base_path()))->all();
        $validator = new BoundaryValidator($entries, $this->roots, new BoundaryRootList($entries, base_path()));
        $composition = CompositionSite::files(base_path());
        $compositionFacts = array_intersect_key($facts, array_flip($composition));
        $otherFacts = array_diff_key($facts, array_flip($composition));

        return [
            ...$validator->violations(array_merge([], ...array_values($otherFacts))),
            ...$validator->compositionViolations(array_merge([], ...array_values($compositionFacts)), base_path()),
        ];
    }

    public function message(): string
    {
        return 'Is the dependency right (add it to the Domain class, with the user\'s yes), or is the code in the '
            .'wrong domain?';
    }

    /**
     * The folder of the name inside every package, beside its src.
     *
     * @return list<string>
     */
    private static function packageFolders(string $name): array
    {
        return ParsedFile::filesMatching(base_path("domain/*/{$name}"));
    }
}
