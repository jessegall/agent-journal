---
name: Pins
description: "Read before you pin a link for the user, or close a pin."
required: false
---

- Pin a link to something outside the journal that is ready for the user with `chat_pins_create`: a design, a pull
  request, a page of the new site. Say what is there, such as "The new booking page is ready", never "Click here".
- Never pin a record of the journal, such as a document, a task or a plan. Dock it with `dock_items_create`, also when
  the user only has to read it.
- Pin the same address again when its words change. That moves it to the front.
- Close your own pin with `chat_pins_delete` once it no longer holds. Leave the user's pins alone.
