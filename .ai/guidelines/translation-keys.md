# Every text has a translation key

A text a person or an agent reads stands in a language file, never in the code: what a page shows, a refusal, a notice, the
description of a tool, and what a state tells an agent. Skills stay whole Markdown files.

- The texts of a domain stand in `domain/<Name>/lang/en/<name>.php`, those of the app in `lang/en/core.php`. The engine loads
  them with the domain, so they go off with it.
- What is sent to an agent stands in a `prompts.php` beside it; see "Prompts stand in a prompts file".
- A language file is flat, with every key written out, and sorted: run `php tools/refactor language-files --apply`.
- A text with a form of its own for none names its counts: `{0} No backup|{1} 1 backup|[2,*] :count backups`. The same tool
  writes them.
- A key says where the text is used: the owner, the folders and the class without the words that say nothing (Http, Data,
  Page, Controller), then the method. `domain/Tasks`, `TaskRefused::ended()` is `tasks.refused.ended`.
- PHP looks a text up with `__('tasks.refused.ended', ['number' => $number])`. A value in a text is an argument such as
  `:number`, never joined to it in the code.
- A label a page always shows is a property that looks its text up when it is read:

```php
#[Computed]
public string $emailLabel {
    get => __('core.pages.login.email_label');
}
```

- No constant holds a text. The `#[Description]` of a tool holds the key, and `JournalTool` looks it up.
- Vue and TypeScript look a text up with `translate("chat.frontend.composer.attach_files")` from `@shared/translate`. Their keys
  stand under `frontend` in the same language files. `php tools/refactor frontend-texts --apply` writes them to
  `@generated/texts`, so a key that does not exist is a type error. A text the server can send, the server sends.
- An error only a developer sees, a line of a log, a query and a name the code reads stay in the code.
- `RawTextValidator` finds a text in the code, and `TranslationKeyValidator` a key without a text and a text without a use.
  `php tools/refactor text-keys --apply` moves every text it finds to its key.
