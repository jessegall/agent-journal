<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Symfony\Component\Finder\Finder;

/**
 * The imports of the browser code that cross a domain's boundary: a domain imports itself, other domains' exports,
 * the shared folders, its own generated code and packages; core imports a domain only through its exports folder.
 */
final readonly class FrontendDomainBoundary
{
    private const string SHELL = 'resources/js';

    private const array SHARED = ['@components', '@layouts', '@shared'];

    /**
     * @param  array<string, string>  $owners  each owner's key with its script folder, as a path from the project root
     */
    public function __construct(private string $project, private array $owners) {}

    /**
     * The boundary of the project, its owners read from the roots file the client manifest writes.
     */
    public static function forProject(string $project): self
    {
        /** @var array{owners: array<string, string>} $written */
        $written = json_decode(
            (string) file_get_contents($project.'/resources/js/generated/domain-roots.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        return new self($project, $written['owners']);
    }

    /**
     * Every refused import, as "<file>: <import>: <why>".
     *
     * @return list<string>
     */
    public function faults(): array
    {
        $faults = [];

        foreach ($this->files() as $file) {
            $owner = $this->ownerOf($file);
            $text = (string) file_get_contents($this->project.'/'.$file);
            preg_match_all(FrontendLayout::IMPORT, $text, $found);

            foreach ($found[2] as $specifier) {
                $refusal = $this->isDomain($owner)
                    ? $this->domainRefusal($owner, $file, $specifier)
                    : $this->coreRefusal($specifier);

                if ($refusal !== null) {
                    $faults[] = "{$file}: {$specifier}: {$refusal}";
                }
            }
        }

        sort($faults);

        return $faults;
    }

    private function domainRefusal(string $owner, string $file, string $specifier): string|null
    {
        $pieces = explode('/', $specifier);
        $first = $pieces[0];
        $second = $pieces[1] ?? '';
        $third = $pieces[2] ?? '';

        return match (true) {
            str_starts_with($specifier, '.') => $this->leavesFolder($owner, $file, $specifier),
            $first === '@domain' => $second === $owner || $third === 'exports' ? null : "another domain's files (@domain/{$second})",
            $first === '@generated' => $third === $owner ? null : "another owner's generated {$second}",
            in_array($first, self::SHARED, true) => in_array('..', $pieces, true) ? 'a shared import leaves its folder' : null,
            $first === '@' => 'the shell (@/) is not a domain\'s to import',
            str_starts_with($specifier, '/') => 'an absolute path',
            default => null,
        };
    }

    private function coreRefusal(string $specifier): string|null
    {
        $pieces = explode('/', $specifier);
        $first = $pieces[0];
        $second = $pieces[1] ?? '';
        $third = $pieces[2] ?? '';
        $leansOnDomain = $first === '@domain' && $third !== 'exports';
        $readsDomainOutput = $first === '@generated' && $this->isDomain($third);

        return match (true) {
            $leansOnDomain => "core reaches into a domain's files (@domain/{$second}); use its exports folder",
            $readsDomainOutput => "core reads a domain's generated {$second} (@generated/{$second}/{$third})",
            default => null,
        };
    }

    private function leavesFolder(string $owner, string $file, string $specifier): string|null
    {
        $target = FrontendLayout::joined(dirname($file), $specifier);
        $folder = $this->owners[$owner];

        return str_starts_with($target.'/', $folder.'/') ? null : 'a relative path leaves the domain';
    }

    private function isDomain(string $owner): bool
    {
        return str_starts_with($this->owners[$owner] ?? self::SHELL, 'domain/');
    }

    /**
     * The owner whose folder holds the file, the deepest first; the shell holds the rest of resources/js.
     */
    private function ownerOf(string $file): string
    {
        $owner = 'web';
        $depth = 0;

        foreach ($this->owners as $key => $folder) {
            $isDeeper = str_starts_with($file, $folder.'/') && strlen($folder) > $depth;

            if ($isDeeper) {
                $owner = $key;
                $depth = strlen($folder);
            }
        }

        return $owner;
    }

    /**
     * Every script file of the shell and of each owner, generated code left out, as paths from the project root.
     *
     * @return list<string>
     */
    private function files(): array
    {
        $folders = array_unique([self::SHELL, ...array_values($this->owners)]);
        $files = [];

        foreach ($folders as $folder) {
            $finder = Finder::create()->files()->in($this->project.'/'.$folder)->name(['*.vue', '*.ts'])
                ->exclude(['generated', 'actions', 'routes', 'wayfinder']);

            foreach ($finder as $found) {
                $files[] = $folder.'/'.str_replace('\\', '/', $found->getRelativePathname());
            }
        }

        return array_values(array_unique($files));
    }
}
