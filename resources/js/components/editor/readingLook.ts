import type { AnyExtension } from "@tiptap/core";
import { DiagramDrawings } from "./diagramDrawings";
import { NoteQuotes } from "./noteQuotes";

/**
 * What makes a text in the editor look as it does on a reading page.
 */
export const READING_LOOK: AnyExtension[] = [DiagramDrawings, NoteQuotes];
