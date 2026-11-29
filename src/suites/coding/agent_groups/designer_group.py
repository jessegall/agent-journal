from engine.agent.groups.agent_group import AgentGroup


class DesignerGroup(AgentGroup):
    """The designers: writing helpers started with the designer profile."""

    key = "designer"
    label = "Designer"
    agent_type = "designer"
    profiles = ("journal-designer",)
