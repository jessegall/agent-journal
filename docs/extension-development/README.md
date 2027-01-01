# Developing extensions

An extension adds something of your own to the journal: a page, a record, a tool for agents. It can also change what is
there: other words, other colours, another chat page, or a part that is switched off.

An extension is a normal Composer package with a domain in it, the same thing the journal itself is made of; a large one
can have [several](split-into-domains.md). You need
to know Laravel, and Vue only when you want to draw something yourself. You do not have to know the journal.

> **Version 6 of the journal is still in development, so what stands here may change.** An extension fits one commit of
> the journal: [Which journal your extension fits](journal-version.md) says how you write that commit down, stay on it
> and move to a newer one.
>
> Is something missing here, or wrong? [Tell us](https://github.com/jessegall/agent-journal/issues): say what you wanted
> to make, and where you got stuck.

## Start here

1. [How it fits together](how-it-fits.md): what a domain is, and how your code gets into a journal.
2. [Your first extension](first-extension.md): from an empty folder to a page that works, with a test.
3. [What an extension can do](what-is-possible.md): what you want, what you write, and a real example of each.
4. [Testing](testing.md): test a command and a page, and check the style and the types.
5. [Which journal your extension fits](journal-version.md): the commit it is made on, and the way to a newer one.

## Go deeper

| You want to | Read |
|---|---|
| know what the domain class does | [The domain class](domain-class.md) |
| split a large extension into parts | [Split an extension into domains](split-into-domains.md) |
| keep something | [Records and tables](records.md) |
| change something, and react to a change | [Commands and events](commands-and-events.md) |
| show something | [Pages](pages.md) |
| send a new value to open pages, or show something that moves | [Live messages](live-messages.md) |
| show users what an empty page becomes | [An example of a page](examples.md) |
| show owners what it looks like before they install it | [Screenshots](screenshots.md) |
| let users choose a value | [Settings](settings.md) |
| ask an owner a few things after the install | [A setup of its own](setup.md) |
| give agents something to use or to know | [Tools and instructions for agents](agents.md) |
| steer what an agent does | [Drive an agent with states](states.md) |
| give agents work they are held to | [Give agents goals](goals.md) |
| explain it to users and agents | [Help pages](help.md) |
| give agents tools without code in the journal | [Tools of a plugin](plugin-tools.md) |
| show numbers and tables on the page of a project | [Dashboard of a plugin](plugin-dashboards.md) |
| check a project with a program of your own | [Checker of a plugin](plugin-checkers.md) |
| use what other domains have | [Work with other domains](other-domains.md) |
| bring a tunnel or a Git server | [Bring an outside service](outside-services.md) |
| change words, colours or a page of the journal | [Change what is there](change-the-journal.md) |
| let others install it | [Install, update and take out](install-and-update.md) |
| know what you do not have to type yourself | [Let the journal write it](journal-writes.md) |
| find out why it does not work | [When something goes wrong](mistakes.md) |
| look up a contract or a mark | [Lists](reference.md) |

## Words you meet

| Word | What it means |
|---|---|
| Domain | everything about one subject, such as Tasks, in one folder |
| Extension | one or more domains in a Composer package of their own |
| Your copy | the fork or copy of the journal that requires your package |
| Record | one row the journal keeps, such as one task |
| Command | one change somebody asks for, such as "create a label" |
| Event | what is said after a change, so that others can react |
| Actor | who does something: a user or an agent |
| Tool | what an agent calls to read or change something |
| Overview | what an agent reads when it starts |

## More to read

- [Developing the Journal](../../.ai/guidelines/developing-the-journal.md): how the journal's own code is written.
- [A small extension](../../tests/Fixtures/Packages/test-extension) that the journal's own tests use. It has a page, a
  word and a colour of its own, a replaced Vue file, and it disables a domain.
- [The licence](../../LICENSE.md): you may use, change and pass on the journal for any purpose, except offering the
  journal, or a version of it, to others as a commercial product or hosted service.

## Not proven yet

Two ways to run an extension are built, but were never tried with a real one: a **private repository**, for your
extension or for your copy of the journal, and a journal that runs in a **Kubernetes cluster**.
