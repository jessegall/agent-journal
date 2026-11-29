from engine.file.file_access import FileAccess
from pathlib import Path

from engine.helper_type.helper_type_book import HelperTypeBook
from engine.provider.helper_launch import HelperLaunch
from engine.provider.launch import Launch
from engine.provider.launch_command import LaunchCommand
from engine.provider.providers import Providers
from engine.provider.program_settings_sync import ProgramSettingsSync
from engine.provider.resumed_session import ResumedSession
from engine.provider.session_start import SessionStart
from core.modules.agents.models.agent import Agent
from core.modules.agents.support.agent_folders import AgentFolders
from core.modules.drivers.models.helper_job import HelperJob
from core.modules.environments.support.environment_rows import EnvironmentRows
from core.modules.helpers.support.helper_programs import HelperPrograms
from core.modules.helpers.support.helper_start_folder import HelperStartFolder
from core.modules.profiles.support.profile_files import ProfileFiles
from core.modules.agents.support.agent_label import AgentLabel
from core.modules.agents.support.new_session_line import NewSessionLine

ENVIRONMENT_VARIABLE = "JOURNAL_ENV"
ACTIVE_VARIABLE = "AGENT_JOURNAL_ACTIVE"
BLANK_LINE = "\n\n"
REPORT_STEP = "When the job is done, stop with your report as your last words. A long report goes in a document: journal doc make with --body."


class HelperCommand:
    """The command line that starts an agent's program on its job, as its provider writes it, in its folder. A
    session that follows an earlier one of the same agent starts with the line that says what it carries."""

    def __init__(self, providers: Providers, folders: AgentFolders, profiles: ProfileFiles, environments: EnvironmentRows, start_folders: HelperStartFolder, programs: HelperPrograms, session_lines: NewSessionLine,
                 sync: ProgramSettingsSync, types: HelperTypeBook) -> None:
        self.session_lines, self.sync, self.types = session_lines, sync, types
        self.providers, self.folders, self.profiles, self.environments = providers, folders, profiles, environments
        self.start_folders, self.programs = start_folders, programs

    def command(self, helper: Agent, job: HelperJob) -> LaunchCommand:
        return self.restarted(helper, job.brief)

    def restarted(self, helper: Agent, job: str) -> LaunchCommand:
        self.start_folders.prepare(helper)
        if FileAccess.is_dir(self.folders.start_folder(helper)):
            self.programs.checked(helper.program, self.folders.folder(helper))
        profile = self.profiles.effective(helper.profile)
        opening = (f"You are {AgentLabel.labelled(helper).text}.", self.session_lines.line(helper), profile.body, job, REPORT_STEP)
        return self.launched(helper, SessionStart(helper.session), BLANK_LINE.join(part for part in opening if part is not None))

    def resumed(self, helper: Agent, job: str) -> LaunchCommand:
        self.sync.prepare(helper.program)
        if FileAccess.is_dir(self.folders.start_folder(helper)):
            self.start_folders.prepare(helper)
        return self.launched(helper, ResumedSession(helper.session), BLANK_LINE.join((job, REPORT_STEP)))

    def launched(self, agent: Agent, session: SessionStart, brief: str) -> LaunchCommand:
        environment = self.environments.find(agent.environment_id)
        variables = {ENVIRONMENT_VARIABLE: environment.name, ACTIVE_VARIABLE: "1"}
        provider = self.providers.provider(agent.program)
        # an interactive type runs its brief as the first prompt of a session, which the journal stops once it reports
        if self.types.is_helper(agent.role) and self.types.find(agent.role).is_interactive:
            return provider.session_command(Launch(Path(environment.folder), self.folders.folder(agent), agent.program_model, "", session, variables, first_prompt=brief))
        launch = HelperLaunch(root=Path(environment.folder), folder=self.folders.folder(agent), model=agent.program_model, launch="", session=session, variables=variables, brief=brief)
        return provider.helper_command(launch)
