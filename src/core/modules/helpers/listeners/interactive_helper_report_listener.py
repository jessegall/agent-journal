from engine.event.changed import Changed
from engine.listener.commit.commit_listener import CommitListener
from engine.event.logged_event import LoggedEvent
from engine.helper_type.helper_type_book import HelperTypeBook
from engine.scope.actor_scope import ActorScope
from core.modules.agents.support.agent_rows import AgentRows
from core.modules.agents.support.agent_program import AgentProgram
from core.modules.drivers.models.helper_job import HelperJob


class InteractiveHelperReportListener(CommitListener[Changed[HelperJob]]):
    """An interactive helper waits for more input once it has reported, so the journal asks its launcher to stop its
    session as soon as the job's report is saved; its next job resumes it like any helper."""

    name = "helpers.interactive-report"
    disabled_scopes = [ActorScope]

    def __init__(self, types: HelperTypeBook, program: AgentProgram, agents: AgentRows) -> None:
        self.types, self.program, self.agents = types, program, agents

    def handle(self, event: Changed[HelperJob], logged: LoggedEvent) -> None:
        job = event.row
        if job.ended_at is None or job.helper_id is None:
            return
        helper = self.agents.find(job.helper_id)
        if helper.ended_at is None and self.types.is_helper(helper.role) and self.types.find(helper.role).is_interactive:
            self.program.request_stop(helper)
