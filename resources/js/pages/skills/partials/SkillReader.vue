<script setup lang="ts">
import Reader from "@components/reader/Reader.vue";
import CodeBlock from "@components/Text/CodeBlock.vue";
import TitledSection from "@components/display/TitledSection.vue";
import { computed, ref } from "vue";
import Icon from "@components/icon/Icon.vue";
import RichText from "@components/Text/RichText.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import SettingGroup from "@components/display/SettingGroup.vue";
import SettingItem from "@components/display/SettingItem.vue";
import TextLink from "@components/Text/TextLink.vue";
import Toast from "@components/feedback/Toast.vue";
import Toggle from "@components/form/Toggle.vue";
import { sendPageAction } from "@shared/pageActions";
import { profile as profileRoute, skillAccess, skillOff, skillOn } from "@generated/routes/accounts";
import type { SkillAccess, SkillPageTargetData, SkillProfileAccess } from "@shared/CoreTypes";
import { oneOf } from "@shared/skillWords";
import HintText from "@components/Text/HintText.vue";

/**
 * The skill read beside the list: where it comes from, its On switch, what each profile gets of it, and its text as
 * agents read it. Turning it off can be undone; a profile that must read it while it is off is named in a note.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{ target: SkillPageTargetData }>();

const ACCESS_WORDS: Record<SkillAccess, { label: string; hint: string }> = {
    none: { label: "No access", hint: "Agents cannot use this skill." },
    access: { label: "Access", hint: "Agents can use this skill when needed." },
    mandatory: { label: "Mandatory", hint: "Agents read this skill before starting." },
};

const CHOICES = (Object.keys(ACCESS_WORDS) as SkillAccess[]).map((value) => ({
    value,
    label: ACCESS_WORDS[value].label,
}));

const turnedOff = ref(false);

const skill = computed(() => props.target.skill);

const mandatoryWhileOff = computed(() =>
    skill.value.isOn ? [] : props.target.profiles.filter((profile) => profile.access === "mandatory"),
);

const offNote = computed(() => {
    const profiles = mandatoryWhileOff.value;

    return profiles.length > 1
        ? `Mandatory for ${names(profiles)}, but off: they start without it. Turn it on, or make it Access for them.`
        : `Mandatory for ${names(profiles)}, but off: ${oneOf(profiles[0]?.profileLabel ?? "")} starts without it. Turn it on, or make it Access for it.`;
});

const summary = computed(() => {
    const mandatory = props.target.profiles.filter((profile) => profile.access === "mandatory").length;
    const granted = props.target.profiles.filter((profile) => profile.access === "access").length;

    return `${mandatory} mandatory · ${granted} with access`;
});

const onHint = computed(() => {
    if (skill.value.isAlwaysOn) return "Every agent reads it, so it cannot be turned off.";

    return skill.value.isOn
        ? "Agents whose profile has it can load it."
        : "Still listed, but no agent can load it. The profiles keep their choice for when it is on again.";
});

function names(profiles: SkillProfileAccess[]): string {
    const labels = profiles.map((profile) => profile.profileLabel);

    return labels.length < 2 ? labels.join("") : `${labels.slice(0, -1).join(", ")} and ${labels[labels.length - 1]}`;
}

function turn(isOn: boolean): void {
    sendPageAction(isOn ? skillOn(skill.value.key) : skillOff(skill.value.key), {}, {
        only: ["results", "selectedKey", "target"],
        onSuccess: () => (turnedOff.value = !isOn),
    });
}

function choose(profile: SkillProfileAccess, selected: SkillAccess): void {
    sendPageAction(skillAccess({ skill: skill.value.key, profile: profile.profileKey }), { access: selected }, {
        only: ["results", "selectedKey", "target"],
    });
}
</script>

<template>
    <Reader :page="target.reader" compact :data-skill-reader="skill.key">
        <template #meta><HintText>Skill · {{ skill.source }}</HintText></template>

        <SettingGroup>
            <SettingItem :title="skill.isOn ? 'On' : 'Off'" :hint="onHint">
                <template v-if="skill.isAlwaysOn">
                    <span class="flex items-center gap-1 text-small text-text-3"
                        ><Icon name="lock" size="sm" />Always on</span
                    >
                </template>
                <template v-else>
                    <Toggle
                        :model-value="skill.isOn"
                        :label="`${skill.key} on`"
                        data-skill-on
                        @update:model-value="turn"
                    />
                </template>
            </SettingItem>
        </SettingGroup>

        <template v-if="mandatoryWhileOff.length > 0">
            <p class="flex items-start gap-2 rounded-lg border border-line p-3 text-text-2" role="note" data-skill-warning>
                <Icon name="alert" size="sm" />
                <span>{{ offNote }}</span>
            </p>
        </template>

        <TitledSection title="Profiles" :level="3" compact>
            <template #summary><span class="text-small text-text-3">{{ summary }}</span></template>
            <SettingGroup>
                <template v-for="profile in target.profiles" :key="profile.profileKey">
                    <SettingItem :title="profile.profileLabel" :hint="ACCESS_WORDS[profile.access].hint">
                        <div class="flex items-center gap-3" :data-skill-profile="profile.profileKey">
                            <TextLink variant="quiet" :href="profileRoute(profile.profileKey)">Open</TextLink>
                            <SegmentedControl
                                :model-value="profile.access"
                                :label="`${profile.profileLabel}: ${skill.key}`"
                                :items="CHOICES"
                                :disabled="skill.isAlwaysOn"
                                @update:model-value="(chosen: SkillAccess) => choose(profile, chosen)"
                            />
                        </div>
                    </SettingItem>
                </template>
            </SettingGroup>
        </TitledSection>

        <TitledSection title="What it says" :level="3" compact>
            <template v-if="target.frontMatter !== ''">
                <CodeBlock data-skill-front-matter framed class="text-text-2">{{
                    target.frontMatter
                }}</CodeBlock>
            </template>
            <RichText :html="target.bodyHtml" />
        </TitledSection>

        <Teleport to="body">
            <template v-if="turnedOff">
                <Toast
                    :text="`Turned ${skill.key} off; no agent can load it.`"
                    undo
                    @undo="turn(true)"
                    @close="turnedOff = false"
                />
            </template>
        </Teleport>
    </Reader>
</template>
