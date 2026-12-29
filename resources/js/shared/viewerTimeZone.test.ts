// @vitest-environment happy-dom
import { expect, it } from "vitest";
import { nameTimeZone } from "@shared/viewerTimeZone";

it("names the viewer's time zone in a cookie the server reads", () => {
    nameTimeZone();

    expect(document.cookie).toContain(`time_zone=${Intl.DateTimeFormat().resolvedOptions().timeZone}`);
});
