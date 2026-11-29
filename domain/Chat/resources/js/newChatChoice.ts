import { forgetStored, keepStoredJson, readStoredJson } from "@library/browserStorage";

/**
 * What a new chat starts on: the driver family, the account with the sign-in revision seen, the model and the effort.
 */
export type NewChatChoice = {
  family: string;
  accountId: string | null;
  accountRevision: number | null;
  model: string;
  effort: string;
};

/** The place the last new chat started in, kept in this browser and checked against the list again on open. */
export type NewChatPlace = {
  sourceType: string;
  sourceId: string;
};

function placeKeyOf(viewerId: string): string {
  return `journal.new-chat-place.${viewerId}`;
}

function draftKeyOf(viewerId: string): string {
  return `journal.new-chat-draft.${viewerId}`;
}

function decodedObject<T>(decoded: unknown): T | null {
  return typeof decoded === "object" && decoded !== null ? (decoded as T) : null;
}

export function readNewChatPlace(viewerId: string): Partial<NewChatPlace> | null {
  return readStoredJson<Partial<NewChatPlace>>("local", placeKeyOf(viewerId), decodedObject);
}

export function keepNewChatPlace(viewerId: string, place: NewChatPlace): void {
  keepStoredJson("local", placeKeyOf(viewerId), place);
}

/** Keeps the dialog's choice while the user changes the defaults on Accounts, so New chat opens on it once more. */
export function keepNewChatDraft(viewerId: string, choice: NewChatChoice): void {
  keepStoredJson("session", draftKeyOf(viewerId), choice);
}

/** The choice kept across a visit to Accounts, given once; without one New chat opens on the defaults. */
export function takeNewChatDraft(viewerId: string): Partial<NewChatChoice> | null {
  const draft = readStoredJson<Partial<NewChatChoice>>("session", draftKeyOf(viewerId), decodedObject);
  forgetStored("session", draftKeyOf(viewerId));

  return draft;
}
