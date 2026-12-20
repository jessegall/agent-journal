# Texts

## Where they stand

- Every text a person or an agent reads stands in a language file: `domain/<Name>/lang/en/<name>.php`, or `lang/en/core.php` for the app.
  PHP looks it up with `__('tasks.refused.ended', ['number' => $number])`, Vue with `translate(...)`. Only an error a developer sees, a log
  line and a query stay in the code.
- A key says where the text is used: the owner, the class without words that say nothing, then the method. A value is an
  argument, never joined to the text.
- The file is one flat sorted list; `php tools/refactor language-files frontend-texts --apply` keeps it so. A text with a count names its
  forms: `{0} No backup|{1} 1 backup|[2,*] :count backups`.
- A text for an agent stands in `prompts.php` beside it: what a state tells it, why it is refused something, a notice, a brief. Its key is
  `<owner>.prompts.<name>`. It says what to do and when. Instructions and skills stay whole Markdown files.
- A domain never writes a text about another domain's subject.

## Words on a screen

Write like a normal app, for someone who was not there when it was built.

- A button or a menu item is a verb with one or two words: Open chat, Download, Delete. A title, a tab and a label are a noun:
  Files, Last backup. Never a sentence, and never how it works inside.
- A notice, a refusal and an empty state are one short sentence, at most two: what is so, and what to do.
- A question names what happens, and its button says the same word: Delete this rule? Delete.
- The same action has the same words everywhere.
- No ids, internal words, stiff or invented phrases. Speak to the reader as you. Raw output stands behind Details.

## Designs, plans and tasks

- A design starts with what it is for and **What always holds**. Then the parts, each with what a person sees first and the code after it;
  then what is stored, what is there already, the order of work and the stories that must hold. It has no history.
- A task says what is there, what to change, which tests prove it and **Done when** in what a person can check. When a design
  changes, its plan and tasks change with it.
