<?php

declare(strict_types=1);

namespace App\Engine\Help;

use App\Engine\Domains\Attributes\HelpIcon;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\ExtensionRoot;
use App\Engine\Help\Contracts\HelpSource;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use App\Enums\Icon;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * All help of the journal: the subjects of the engine, of every domain that runs and of what is added to them, and the
 * guide for those who build extensions. Its files are read once in a request.
 */
#[Scoped]
final class HelpLibrary
{
    /**
     * The folder of a domain, or of the journal itself, that holds its help.
     */
    public const string FOLDER = 'resources/help';

    /**
     * @var list<HelpSubject>
     */
    private array $subjects;

    private HelpGuide $guide;

    public function __construct(
        private readonly Journal $journal,
        private readonly Filesystem $files,
        private readonly HelpReader $reader,
        private readonly HelpGuideReader $guideReader,
    ) {}

    /**
     * Every subject there is help about, in the order a reader sees them.
     *
     * @return list<HelpSubject>
     */
    public function subjects(): array
    {
        return $this->subjects ??= $this->readSubjects();
    }

    /**
     * The subject with the key; none without help about it.
     *
     * @param  string  $key
     * @return Option<HelpSubject>
     */
    public function subjectOf(string $key): Option
    {
        return Option::fromValue(
            array_find($this->subjects(), static fn (HelpSubject $subject): bool => $subject->key === $key),
        );
    }

    /**
     * The guide for those who build extensions.
     */
    public function guide(): HelpGuide
    {
        return $this->guide ??= $this->guideReader->guide();
    }

    /**
     * The page with the id, such as automation/checks or guide/pages; none for an id no page has.
     *
     * @param  string  $id
     * @return Option<HelpPage>
     */
    public function pageOf(string $id): Option
    {
        return Option::fromValue(array_find($this->pages(), static fn (HelpPage $page): bool => $page->id() === $id));
    }

    /**
     * Every page: those of the subjects, then those of the guide.
     *
     * @return non-empty-list<HelpPage>
     */
    public function pages(): array
    {
        $ofSubjects = array_map(static fn (HelpSubject $subject): array => $subject->pages, $this->subjects());

        return [...array_merge(...$ofSubjects), ...$this->guide()->pages()];
    }

    /**
     * Every subject with a page, by its position and then its name.
     *
     * @return list<HelpSubject>
     */
    private function readSubjects(): array
    {
        $subjects = [];

        foreach ($this->folders() as $folder) {
            foreach ($this->reader->subjectIn($folder) as $subject) {
                $subjects[] = $subject;
            }
        }

        usort($subjects, self::inOrder(...));

        return $subjects;
    }

    /**
     * Orders subjects by position and name, with those under a heading after the others and together.
     */
    private static function inOrder(HelpSubject $first, HelpSubject $second): int
    {
        return [iterator_to_array($first->heading, false), $first->position(), $first->title]
            <=> [iterator_to_array($second->heading, false), $second->position(), $second->title];
    }

    /**
     * Every folder that may hold help: those of the journal itself, that of each domain, then those of the sources.
     *
     * @return list<HelpFolder>
     */
    private function folders(): array
    {
        $sources = $this->journal->extensions()
            ->implementing(HelpSource::class)
            ->gather(static fn (HelpSource $source): array => $source->folders());

        return array_values([
            ...array_map(self::folderOfJournal(...), $this->files->directories(base_path(self::FOLDER))),
            ...array_map(self::folderOfDomain(...), $this->journal->domains()->make()),
            ...$sources,
        ]);
    }

    /**
     * The folder about a part of the journal that is no domain, whose files name the subject.
     */
    private static function folderOfJournal(string $path): HelpFolder
    {
        $key = basename($path);

        return new HelpFolder($path, $key, Str::headline($key));
    }

    /**
     * The folder a domain keeps its help in, about the domain itself.
     */
    private static function folderOfDomain(Domain $domain): HelpFolder
    {
        $path = DomainFolder::pathOf($domain).'/'.self::FOLDER;
        $named = Reflector::of($domain);
        $isNamed = $named->hasAttribute(HelpIcon::class);
        $ownIcon = Option::when($isNamed, static fn (): Icon => $named->attribute(HelpIcon::class)->icon);
        $navigation = $domain->navigation();
        $icon = $navigation->journalIcon()->orElse($ownIcon);

        $heading = self::headingOf($domain);

        return new HelpFolder($path, DomainRegistry::keyOf($domain), $domain->title(), $icon, $heading);
    }

    /**
     * The title of the extension of several the domain belongs to; none for any other domain.
     *
     * @param  Domain  $domain
     * @return Option<string>
     */
    private static function headingOf(Domain $domain): Option
    {
        $isPart = DomainFolder::isOfExtension($domain::class);

        return Option::when(
            $isPart,
            static fn (): string => app()
                ->make(ExtensionRoot::ofDomainClass($domain::class)->extensionClass())
                ->title(),
        );
    }
}
