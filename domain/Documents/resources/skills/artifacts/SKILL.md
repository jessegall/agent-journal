---
name: Artifacts
description: "Read when somebody asks for an artifact, a web page or a design to look at, and you have no tool to publish one."
required: false
---

You run without a terminal, and Claude publishes artifacts only from one. Another agent publishes the page for you.

1. Make the page as one HTML file that stands by itself: its styles, scripts and pictures inside it.
2. Put the whole file in a document with `documents_create`, in one code block marked `html`. Say in the title what the
   page is.
3. Did an agent start you? Write to it with `messages_create` and `requestsAnswer`: the document, and the request to save
   the HTML as a file, publish it as an artifact and send you the link. Give that link to whoever asked for the page.
4. Does no agent above you have the tool, or did a user start you? Give your user the document, with one line that says
   what the page is and that a chat in a terminal can publish it.

Changed the page? Change the same document with `documents_update`, and ask for the same artifact to be updated.
