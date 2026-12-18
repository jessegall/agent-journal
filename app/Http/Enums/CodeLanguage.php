<?php

declare(strict_types=1);

namespace App\Http\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * The languages of code a file's preview names, each found by the extension of the file's name.
 */
enum CodeLanguage: string
{
    use ComparesSelf;
    case Php = 'php';
    case JavaScript = 'javascript';
    case TypeScript = 'typescript';
    case Vue = 'vue';
    case Python = 'python';
    case Shell = 'shell';
    case Ruby = 'ruby';
    case Go = 'go';
    case Rust = 'rust';
    case Java = 'java';
    case Css = 'css';
    case Html = 'html';
    case Sql = 'sql';
    case Json = 'json';
    case Yaml = 'yaml';
    case Xml = 'xml';

    /**
     * The language of files with the extension, written in small letters; none for an extension of no known language.
     *
     * @param  string  $extension
     * @return Option<self>
     */
    public static function ofExtension(string $extension): Option
    {
        foreach (self::cases() as $language) {
            if (in_array($extension, $language->extensions(), true)) {
                return new Some($language);
            }
        }

        return None::create();
    }

    /**
     * The extensions of every language, written in small letters.
     *
     * @return list<string>
     */
    public static function extensionsOfAll(): array
    {
        $extensions = array_map(static fn (self $language): array => $language->extensions(), self::cases());

        return array_merge(...$extensions);
    }

    /**
     * The extensions of the language's files, written in small letters.
     *
     * @return list<string>
     */
    public function extensions(): array
    {
        return match ($this) {
            self::Php => [
                'php',
            ],
            self::JavaScript => [
                'js',
                'mjs',
                'cjs',
                'jsx',
            ],
            self::TypeScript => [
                'ts',
                'tsx',
            ],
            self::Vue => [
                'vue',
            ],
            self::Python => [
                'py',
            ],
            self::Shell => [
                'sh',
                'bash',
                'zsh',
            ],
            self::Ruby => [
                'rb',
            ],
            self::Go => [
                'go',
            ],
            self::Rust => [
                'rs',
            ],
            self::Java => [
                'java',
            ],
            self::Css => [
                'css',
                'scss',
            ],
            self::Html => [
                'html',
                'htm',
            ],
            self::Sql => [
                'sql',
            ],
            self::Json => [
                'json',
            ],
            self::Yaml => [
                'yaml',
                'yml',
            ],
            self::Xml => [
                'xml',
            ],
        };
    }

    /**
     * The language's name, as a preview shows it above the code.
     */
    public function label(): string
    {
        return match ($this) {
            self::Php => __('core.code_language.php'),
            self::JavaScript => __('core.code_language.javascript'),
            self::TypeScript => __('core.code_language.typescript'),
            self::Vue => __('core.code_language.vue'),
            self::Python => __('core.code_language.python'),
            self::Shell => __('core.code_language.shell'),
            self::Ruby => __('core.code_language.ruby'),
            self::Go => __('core.code_language.go'),
            self::Rust => __('core.code_language.rust'),
            self::Java => __('core.code_language.java'),
            self::Css => __('core.code_language.css'),
            self::Html => __('core.code_language.html'),
            self::Sql => __('core.code_language.sql'),
            self::Json => __('core.code_language.json'),
            self::Yaml => __('core.code_language.yaml'),
            self::Xml => __('core.code_language.xml'),
        };
    }
}
