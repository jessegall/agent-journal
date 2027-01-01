import { follow } from "./follow";
import { IMPORTED } from "./names";

const NO_DOT = "NoDot";
const channel = echo.private("journal");

channel.listen(".NobodySends", show);
channel.listen(NO_DOT, show);
channel.listen(".Heard", show);
channel.listen(IMPORTED, show);
channel.listen(`.${kind}`, show);
// The server names these: Menu::$missing.
follow(menu.value?.missing ?? []);
// The server names these: Menu::$readAgainOn.
follow(menu.value?.readAgainOn ?? []);
follow([".Listed"]);
useViewerEvent<{ name: string }>(".Wrapped", show);
dismissal.listen();
channel.listen(".value.roomScene@room", show);
channel.listen(".value.missing@room", show);
