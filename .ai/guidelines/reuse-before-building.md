# Reuse the abstractions before building a new one

A feature, especially one that spans domains, is built from the constructs the journal already has: a child page, an
agent on a profile, an MCP tool, a provider a domain class implements, a list layout, a live prop. It is never a copy of
one with a special case for the new feature.

## Before you write a new construct

Check these questions in order and stop at the first yes.

1. Does an existing construct already do the job? Use it as it is, configured by the caller: a domain adds a child page
   to another domain's page, or gives an agent on a profile the tools it needs, and the construct it reuses holds no
   word about the feature.
2. Would it do the job after a small change to make it general: an interface beside a concrete class, a contract a
   domain class implements, a registry a domain adds to, a parameter in place of a fixed value? Make that change, in its
   own commit, and use it. A concrete class that only one caller can use becomes a contract every caller can fill, and
   the old caller fills it too.
3. Do two features need the same new thing? Build it once as the general construct, with the first feature as its
   first user.
4. Is it a small step, a calculation or a map that one class needs? It stays a method of that class, the owner: the class
   whose answer changes when the rule changes. No class is written for one caller.
5. Otherwise, the new class has two callers today, or a duty of its own: an entry point of the framework, a contract with
   callers in another module, or a typed value that crosses a boundary. A fake in a test is no caller.

## Where a small piece goes

- One step or one refusal: a private method of its caller. A check of the whole project: the validator that already owns it.
- A calculation: the method that uses it. Several owners share it as a method of the subject in `Utils`; shared work that
  uses files or services stands in `Support`.
- Classes found by a key: the registry, with the map it shares with others in its base.
- Reading and writing outside the models: a `Store`. It is the one kind of class for that; there are no repositories.
- `php tools/refactor remove-dead-classes` also lists the classes one other class names, to look at; it never deletes them.

## What is nearly the same is written once

- Two classes or two methods that differ only in names and values are one: a base class or a trait for classes that fill in
  the same steps, a method of the class that owns the subject for the same work, with what differs given to it
  (`SharedCodeValidator`). It lists each group with all its names. Methods that list what is a class's own, such as a
  tool's `schema()` or a model's `create()`, stay apart.

## What never happens

- A check of which feature, page, domain or profile is calling, or a flag that switches a construct into a mode for one
  feature. What differs is declared by the caller and asked of it.
- A second copy of a construct for one feature: a second list, dialog, page, runner or service that does the same job.
- A construct that names the feature or domain that uses it. The parent never knows its children: a domain adds to a
  page, a registry or a reader from its own domain class, and core never names a domain.

## Where it is written

A generalisation made for a feature is a decision: write down its reason, and update the guideline it changes when it
changes how domains are built.
