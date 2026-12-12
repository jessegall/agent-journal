# Reuse the abstractions before building a new one

A feature, especially one that spans domains, is built from the constructs the journal already has: a child page, an
agent on a profile, an MCP tool, a provider a domain class implements, a list layout, a live prop. It is never a copy of
one with a special case for the new feature.

## Before you write a new construct

Check these questions in order and stop at the first yes.

1. Does an existing construct already do the job? Use it as it is: the script editor's helper is the ordinary chat,
   injected as a child page, with an agent on a profile whose MCP tools do the editing. The chat holds no word about
   scripts.
2. Would it do the job after a small change to make it general: an interface beside a concrete class, a contract a
   domain class implements, a registry a domain adds to, a parameter in place of a fixed value? Make that change, in its
   own commit, and use it. A concrete class that only one caller can use becomes a contract every caller can fill, and
   the old caller fills it too.
3. Do two features need the same new thing? Build it once as the general construct, with the first feature as its
   first user.
4. Otherwise, build the new construct general from the start, so the next feature reuses it.

## What never happens

- A check of which feature, page, domain or profile is calling (`if editor chat`, `if script`), or a flag that switches
  a construct into a mode for one feature. What differs is declared by the caller and asked of it.
- A second copy of a construct for one feature: a second chat, list, dialog or runner.
- A construct that names the feature or domain that uses it. The parent never knows its children: a domain adds to a
  page, a registry or a reader from its own domain class, and core never names a domain.

## Where it is written

A generalisation made for a feature is a decision: write it into doc 320 with its reason, and into the Domain
blueprint (doc 281) and its guideline when it changes how domains are built.
