from engine.enums.hook_event_name import HookEventName
from engine.command.context import Context
from engine.event.changed import Changed
from engine.helper_type.helper_type_book import HelperTypeBook
from engine.listener.save_listener import SaveListener
from engine.scope.actor_scope import ActorScope
from core.modules.agents.support.agent_program import AgentProgram
from core.modules.agents.support.agent_rows import AgentRows
from engine.enums.hook_answer import HookAnswer
from core.modules.drivers.models.hook_call import HookCall


class InteractiveHelperReportListener(SaveListener[Changed[HookCall]]):
    """A helper's report is taken when its program ends, which a headless helper does on its own after its stop. An
    interactive helper waits for more input instead, so once the journal allows its stop the journal asks its launcher
    to end the session; the report then follows as for any helper, and its next job resumes it (user 34779, 34793)."""

    name = "helpers.interactive-report"
    disabled_scopes = [ActorScope]

    def __init__(self, types: HelperTypeBook, program: AgentProgram, agents: AgentRows) -> None:
        self.types, self.program, self.agents = types, program, agents

    def handle(self, event: Changed[HookCall], context: Context) -> None:
        call = event.row
        was_allowed = event.old_row is not None and event.old_row.answer == HookAnswer.ALLOWED
        # a stop that waits on background work is a pause, not the end of the job: the session goes on when it ends
        if call.hook != HookEventName.STOP.value or call.answer != HookAnswer.ALLOWED or was_allowed or call.has_background_work:
            return
        helper = self.agents.find(call.session_agent_id)
        if helper.ended_at is None and self.types.is_helper(helper.role) and self.types.find(helper.role).is_interactive:
            self.program.request_stop(helper)
