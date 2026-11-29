from typing import ClassVar

from engine.agent.agent_roster import AgentRoster
from engine.enums.access import Access
from engine.helper_type.command_allow_list import CommandAllowList
from engine.helper_type.helper_behaviours import HelperBehaviours


class HelperType:
    """A kind of helper a module or a suite registers, as a class with plain fields: its file access and
    how it starts and holds work. A subclass extends its base and takes every field it does not set from
    it. Every agent outside the main agents is a helper of one of these kinds; whether it reads or writes
    is the kind's access. journal_runs are the journal lines the journal itself runs under an agent of the
    kind, which its list must allow."""

    key: ClassVar[str]
    label: ClassVar[str]
    access: ClassVar[Access] = Access.READ
    separate_folder: ClassVar[bool] = False
    # a writing type that works in the project's own checkout, as the main agent does, in the main agent's place
    stands_in_for_main: ClassVar[bool] = False
    # a writing type that works in the project's own checkout beside the main agent, such as a designer saving designs
    writes_beside_main: ClassVar[bool] = False
    # a type that runs as an interactive session, for tools its program offers only there, such as Claude Code's Artifact
    is_interactive: ClassVar[bool] = False
    default_profile: ClassVar[str] = ""
    start_line: ClassVar[str] = ""
    roster: ClassVar[type[AgentRoster] | None] = None
    run_limit_key: ClassVar[str] = ""
    kept_limit_key: ClassVar[str] = ""
    profile_limits_key: ClassVar[str] = ""
    queue_limit_key: ClassVar[str] = ""
    job_command: ClassVar[tuple[str, ...]] = ()
    job_task_flag: ClassVar[str] = ""
    line: ClassVar[str] = ""
    behaviours: ClassVar[HelperBehaviours]
    commands: ClassVar[CommandAllowList]
    journal_runs: ClassVar[tuple[str, ...]] = ()

    @classmethod
    def bases(cls) -> tuple[str, ...]:
        return tuple(base.key for base in cls.__mro__[1:] if issubclass(base, HelperType) and "key" in vars(base))

    @classmethod
    def declares(cls, field: str) -> bool:
        return any(field in vars(base) for base in cls.__mro__)
