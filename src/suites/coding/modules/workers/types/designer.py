from engine.enums.access import Access
from core.modules.helpers.types.helper import Helper


class Designer(Helper):
    """A helper that designs screens and flows: it writes, beside the main agent in the project's own checkout, so it
    saves its designs and publishes them as artifacts itself (user 34585)."""

    key = "designer"
    label = "Designer"
    access = Access.WRITING
    writes_beside_main = True
    # Claude Code offers its Artifact tool only to an interactive session (user 34755)
    is_interactive = True
    line = "Designs screens and flows, saves them under docs/designs and publishes them as artifacts."
