import { expect, it } from "vitest";
import { excerptAround, firstSentenceOf, holdsWordStarts } from "@shared/wordStart";

it("finds a word by its start, also inside a name with underscores", () => {
    expect(holdsWordStarts("plugin_files_read", "file")).toBe(true);
    expect(holdsWordStarts("Reads a profile", "file")).toBe(false);
});

it("needs every one of the words", () => {
    expect(holdsWordStarts("Reads one file of a plugin", "plug read")).toBe(true);
    expect(holdsWordStarts("Reads one file of a plugin", "plug write")).toBe(false);
});

it("starts the excerpt a little before the first word it finds", () => {
    const text = "Gives everything there is to know about the folder of your project and each file in it.";

    expect(excerptAround(text, "file")).toBe("… the folder of your project and each file in it.");
    expect(excerptAround(text, "gives")).toBe(text);
});

it("gives the first sentence, also of a text that has only one", () => {
    expect(firstSentenceOf("Stops a process. You are not told of it.")).toBe("Stops a process.");
    expect(firstSentenceOf("Reads version 1.2 of a file")).toBe("Reads version 1.2 of a file");
});
