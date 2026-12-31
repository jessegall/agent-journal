---
name: Functional design
description: "Read before you design what to build: the stories from every angle, the examples, and the work in phases."
required: false
---

A functional design says what the product does and how the work is divided. Do the thinking here, so that a builder on a
cheaper model starts without asking you. It holds for any product and any language.

**The design is a document:** `documents_create`, whole, with the parts below in this order. What you hand in is a report of a
few lines that names the document. The user reads the design; the agent that asked for it reads the report.

## The ladder: climb it step by step

1. **The words.** Put the request in the design as the user wrote it. What is true when the work is done? One or two
   sentences.
2. **What stands.** Look before you design: what the product does here now, and what already does part of the job. Name the
   place, such as `src/orders/cancel.ts:40`. Keep what you saw apart from what you conclude.
3. **Who acts.** List them all: people by their situation ("a member who forgot the password", never "a user"), other
   systems, a timer, somebody careless and somebody hostile. Give each their goals, in the order you would explain them.
4. **The stories.** For each goal, go down the ladder of angles below. Group them in books, such as "Refusals of an order".
5. **The examples.** Beside each book, show it with real values: see Examples.
6. **What it is built from.** Which parts that exist serve, what is new, what is kept and where. For each part, what it
   must show when it is done. The builder chooses the tests.
7. **Phases.** In order, each a slice through the whole product that works by itself, with what is true when it is done.
   Split each in tasks that can be checked alone. Mark where the user should look first.
8. **What is left.** What is out of scope, what you could not find out, and each choice with what it costs and which you
   would take. Ask only what nobody but the user can decide.

## The ladder of angles

Take each goal through all of these. The faults that hurt live in the lower half, and a first draft stops above it.

1. **It works.** What does the one who acts see?
2. **Another way in.** Which other data, start or rule changes the result? "Manage" hides several actions.
3. **The edges.** None, one, many, the limit, one past it, very long, odd characters, midnight.
4. **Refused.** Who may not, and when? What was asked, what they read, what stays as it was, what they can do next.
5. **It fails.** At each step, what can go wrong? What was noticed, and what still holds?
6. **It goes on.** Who is told, who acts, what was kept? Something that stops while nobody is told is the fault.
7. **Twice, or two at once.** A double click, a repeated request, two people on one record.
8. **Cut off.** The program dies, the machine restarts, the person walks away halfway. Who picks it up?
9. **Misused.** Name the attack: "changes the number in the address to read another member's order".
10. **Much of it.** A thousand at once. What may it cost, and what must stay quick?

**How many?** One changed rule or screen: at least 10. A new feature: at least 30. A new part of the product: at least 50.
Fewer means that angles are missing.

## A story

- Its title says what happens: "Login is refused after five wrong passwords", never "Login".
- Then who, what they do, what they see, and what has changed. An outcome somebody can see, never a step in code.
- One rule in one story. More than five examples under it? Split it.
- You cannot say how it ends? That is a question, not a story. Write the question down.

> **A second press on Pay charges once.** Mira pays € 24.50 for order 1041 on a slow train and presses Pay twice. She sees
> "Paying…" after the first press, and one receipt. The bank has one charge; the second press found the first one.

## Examples

Plenty, with real values and made-up names. Choose what shows it best:

| It is about | Show |
|---|---|
| a rule | what goes in and what comes out, in a table, the edges included |
| a screen | the words on it, when it is empty, full and refused |
| a call or a tool | the whole call and its answer, and one that is refused |
| something kept | one record with its fields filled in |
| code | the shape in a few lines, with the file it belongs in, never the whole code |
| steps | a `diagram`, one arrow to a line |

## Before you hand it in

Read the titles of all stories aloud, as one walk through the product. Is a step missing, or could a builder still ask you
something? Then it is not done.
