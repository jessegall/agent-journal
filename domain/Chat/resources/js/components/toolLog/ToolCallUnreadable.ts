/**
 * A tool call whose detail the journal would not give: it went, or the viewer may no longer see it.
 */
export class ToolCallUnreadable extends Error {
    constructor(readonly callId: string) {
        super(`The tool call ${callId} could not be read.`);
        this.name = "ToolCallUnreadable";
    }
}
