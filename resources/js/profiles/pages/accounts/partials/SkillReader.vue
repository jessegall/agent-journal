<script setup lang="ts">
import { computed, ref } from "vue";
import Icon from "@library/Icon";
import RichText from "@library/RichText";
import SegmentedControl from "@library/SegmentedControl";
import SettingGroup from "@library/SettingGroup";
import SettingRow from "@library/SettingRow";
import TextLink from "@library/TextLink";
import Toast from "@library/Toast";
import Toggle from "@library/Toggle";
import { sendPageAction } from "@library/pageActions";
import { profile as profileRoute, skillAccess, skillOff, skillOn } from "@generated/routes/accounts";
import type { SkillAccess, SkillProfileAccess, SkillReader } from "@library/CoreTypes";
import { oneOf } from "./skillWords";

/**
 * The skill read beside the list: where it comes from, its On switch, what each profile gets of it, and its text as
 * agents read it. Turning it off can be undone; a profile that must read it while it is off is named in a note.
 */
const props = defineProps<{ reader: SkillReader }>();

const ACCESS_WORDS: Record<SkillAccess, { label: string; hint: string }> = {
    none: { label: "No access", hint: "Cannot load it." },
    access: { label: "Access", hint: "Loads it when its work calls for it." },
    mandatory: { label: "Mandatory", hint: "Reads it before it starts." },
};

const CHOICES = (Object.keys(ACCESS_WORDS) as SkillAccess[]).map((value) => ({
    value,
    label: ACCESS_WORDS[value].label,
}));

const turnedOff = ref(false);

const skill = computed(() => props.reader.skill);

const mandatoryWhileOff = computed(() =>
    skill.value.isOn ? [] : props.reader.profiles.filter((profile) => profile.access === "mandatory"),
);

const offNote = computed(() => {
    const profiles = mandatoryWhileOff.value;

    return profiles.length > 1
        ? `Mandatory for ${names(profiles)}, but off: they start without it. Turn it on, or make it Access for them.`
        : `Mandatory for ${names(profiles)}, but off: ${oneOf(profiles[0]?.profileLabel ?? "")} starts without it. Turn it on, or make it Access for it.`;
});

const summary = computed(() => {
    const mandatory = props.reader.profiles.filter((profile) => profile.access === "mandatory").length;
    const granted = props.reader.profiles.filter((profile) => profile.access === "access").length;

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
        only: ["skills", "shown"],
        onSuccess: () => (turnedOff.value = !isOn),
    });
}

function choose(profile: SkillProfileAccess, chosen: SkillAccess): void {
    sendPageAction(skillAccess({ skill: skill.value.key, profile: profile.profileKey }), { access: chosen }, {
        only: ["skills", "shown"],
    });
}
</script>

<template>
    <article class="space-y-4 p-4" :data-skill-reader="skill.key">
        <header>
            <p class="text-small text-text-3">Skill · {{ skill.source }}</p>
            <h2 class="mt-1 font-mono text-title font-semibold">{{ skill.key }}</h2>
            <p class="text-text-2">{{ skill.description }}</p>
        </header>

        <SettingGroup>
            <SettingRow :title="skill.isOn ? 'On' : 'Off'" :hint="onHint">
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
            </SettingRow>
        </SettingGroup>

        <template v-if="mandatoryWhileOff.length > 0">
            <p class="flex items-start gap-2 rounded-lg border border-line p-3 text-text-2" role="note" data-skill-warning>
                <Icon name="alert" size="sm" />
                <span>{{ offNote }}</span>
            </p>
        </template>

        <section class="space-y-2">
            <div class="flex items-baseline justify-between">
                <h3 class="font-medium">Profiles</h3>
                <span class="text-small text-text-3">{{ summary }}</span>
            </div>
            <SettingGroup>
                <template v-for="profile in reader.profiles" :key="profile.profileKey">
                    <SettingRow :title="profile.profileLabel" :hint="ACCESS_WORDS[profile.access].hint">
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
                    </SettingRow>
                </template>
            </SettingGroup>
        </section>

        <section class="space-y-2">
            <h3 class="font-medium">What it says</h3>
            <template v-if="reader.frontMatter !== ''">
                <pre class="overflow-x-auto rounded-field border border-line bg-code-bg px-3 py-2.5 font-mono text-small text-text-2" data-skill-front-matter>{{
                    reader.frontMatter
                }}</pre>
            </template>
            <RichText :html="reader.bodyHtml" />
        </section>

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
    </article>
</template>
