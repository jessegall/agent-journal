<?php

declare(strict_types=1);

namespace App\Engine\Utils;

/**
 * How the access keys of well-known services start, in one place for all that keeps them out of a text.
 */
final class ServiceKeyShape
{
    /**
     * The first letters of a key of GitHub, GitLab, Stripe, OpenAI or Anthropic, as an expression the browser reads too.
     * The short sk- counts only at the start of a word, as it also stands in names such as disk-usage.
     */
    public const string START = '(?:gh[opusr]_|github_pat_|glpat-|sk_live_|(?<![A-Za-z0-9])sk-)';
}
