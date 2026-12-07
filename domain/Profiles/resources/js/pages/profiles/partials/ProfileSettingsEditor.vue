<script setup lang="ts">
import Button from "@components/button/Button.vue";
import SettingGroup from "@components/display/SettingGroup.vue";
import SettingItem from "@components/display/SettingItem.vue";
import StatusBanner from "@components/feedback/StatusBanner.vue";
import ToastSurface from "@components/feedback/ToastSurface.vue";
import Input from "@components/form/Input.vue";
import Select from "@components/form/Select.vue";
import Textarea from "@components/form/Textarea.vue";
import Icon from "@components/icon/Icon.vue";
import Reader from "@components/reader/Reader.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import { router } from "@inertiajs/vue3";
import type { ModelTier, ProfileDriverDefault } from "@generated/types/core";
import type { ProfilePageTargetData, ProfileSettingsData, ProfileSettingsEditorData, ProfileSkillList } from "@generated/types/profiles";
import type { EditableCopy } from "@shared/editableCopy";
import { fillText } from "@shared/fillText";
import { useKeyedForm } from "@shared/keyedPost";
import { computed, ref, watch } from "vue";
import ProfileDriverSettings from "./ProfileDriverSettings.vue";
import ProfileGrantSettings from "./ProfileGrantSettings.vue";
import ProfileSkillSettings from "./ProfileSkillSettings.vue";

const props = defineProps<{
    profile: ProfilePageTargetData;
    editor: ProfileSettingsEditorData;
    skills?: ProfileSkillList;
    texts: Record<string, string>;
}>();

type Settings = EditableCopy<ProfileSettingsData>;

function copy(settings: ProfileSettingsData): Settings {
    return JSON.parse(JSON.stringify(settings)) as Settings;
}

function draftOf(editor: ProfileSettingsEditorData): Settings {
    return copy({
        ...editor.settings,
        preferredTier: editor.settings.preferredTier ?? editor.activeSettings.preferredTier,
        preferredDriver: editor.settings.preferredDriver ?? editor.activeSettings.preferredDriver,
    });
}

const editing = ref(false);
const form = ref(draftOf(props.editor));
const rendered = ref(props.editor);
const notice = ref("");
const applied = ref<number>();
const stageForm = useKeyedForm();
const isSaving = computed(() => stageForm.form.processing);
const applyForm = useKeyedForm();
const isApplying = computed(() => applyForm.form.processing);
const unconfirmed = computed(() => [stageForm, applyForm].find((change) => change.uncertain.value !== undefined));
const review = ref(false);

const staged = computed(() => props.editor.baseActiveRevision !== null);
const stale = computed(
    () =>
        review.value ||
        rendered.value.settingsVersion !== props.editor.settingsVersion ||
        rendered.value.activeRevision !== props.editor.activeRevision ||
        (rendered.value.baseActiveRevision !== null &&
            rendered.value.baseActiveRevision !== rendered.value.activeRevision),
);
const dirty = computed(() => JSON.stringify(form.value) !== JSON.stringify(draftOf(rendered.value)));
const active = computed(() => props.editor.activeSettings);
const shown = computed(() => (editing.value ? form.value : active.value));
const drivers = computed(() => props.editor.drivers.map((driver) => ({ value: driver.key, label: driver.label })));
const tiers = computed(() => Object.entries(props.editor.tiers).map(([value, label]) => ({ value, label })));
const tierChoice = computed(() => String(shown.value.preferredTier));
const selectedDriver = computed(() => form.value.preferredDriver?.driver);
const offeredDrivers = computed(() => [
    { value: "", label: props.texts.noPreferredDriver },
    ...drivers.value,
    ...(hasBadDriver.value && selectedDriver.value
        ? [{ value: selectedDriver.value, label: selectedDriver.value, disabled: true }]
        : []),
]);
const driverLabel = computed(
    () =>
        drivers.value.find((driver) => driver.value === shown.value.preferredDriver?.driver)?.label ??
        props.texts.noPreferredDriver,
);
const selectedDrivers = computed(() =>
    props.editor.drivers.filter(
        (driver) =>
            driver.key === shown.value.preferredDriver?.driver ||
            shown.value.defaults.drivers.some((entry) => entry.driver === driver.key),
    ),
);
const hasBadDriver = computed(
    () => typeof selectedDriver.value === "string" && !drivers.value.some(({ value }) => value === selectedDriver.value),
);
const hasBadChoice = computed(
    () =>
        hasBadDriver.value ||
        form.value.defaults.drivers.some((entry) => {
            const driver = props.editor.drivers.find((choice) => choice.key === entry.driver);
            if (!driver) return true;
            return (
                (entry.model !== null && !driver.models.includes(entry.model)) ||
                (entry.effort !== null && !driver.efforts.includes(entry.effort))
            );
        }),
);

const say = (key: string, fields: Record<string, number> = {}) => fillText(props.texts[key], fields);
const meta = computed(() => {
    const fields = { revision: props.editor.activeRevision };
    if (props.editor.isBuiltIn) return say("builtInRevision", fields);
    return say(editing.value ? "editRevision" : "revision", fields);
});

watch(
    () => props.editor,
    (editor) => {
        if (!editing.value && !isSaving.value && !isApplying.value) {
            rendered.value = editor;
            form.value = draftOf(editor);
        }
    },
);

function begin(): void {
    rendered.value = props.editor;
    form.value = draftOf(props.editor);
    editing.value = true;
    notice.value = "";
    applied.value = undefined;
}

function cancel(): void {
    editing.value = false;
    review.value = false;
    notice.value = "";
}

function reload(): void {
    const previous = active.value;
    const local = form.value;
    router.reload({
        only: ["shown", "editor", "skills"],
        preserveErrors: true,
        onSuccess: () => {
            const next = draftOf(props.editor);
            for (const key of ["label", "description", "preferredTier", "preferredDriver"] as const) {
                if (JSON.stringify(local[key]) !== JSON.stringify(previous[key]))
                    Object.assign(next, { [key]: local[key] });
            }
            if (JSON.stringify(local.defaults) !== JSON.stringify(previous.defaults)) next.defaults = local.defaults;
            if (JSON.stringify(local.grants) !== JSON.stringify(previous.grants)) next.grants = local.grants;
            if (local.skills.length) next.skills = local.skills;
            rendered.value = props.editor;
            form.value = next;
            review.value = false;
            notice.value = "";
        },
    });
}

function updateDriver(defaults: ProfileDriverDefault): void {
    const drivers = form.value.defaults.drivers.filter((entry) => entry.driver !== defaults.driver);
    if (defaults.model !== null || defaults.effort !== null) drivers.push(defaults);
    form.value.defaults = { drivers };
}

function defaultsFor(driver: string): ProfileDriverDefault {
    return (
        shown.value.defaults.drivers.find((entry) => entry.driver === driver) ?? { driver, model: null, effort: null }
    );
}

function chooseTier(value: string): void {
    if (Object.hasOwn(props.editor.tiers, value)) form.value.preferredTier = Number(value) as ModelTier;
}

function version() {
    return { settingsVersion: rendered.value.settingsVersion, activeRevision: rendered.value.activeRevision };
}

function refused(reason: string | null): void {
    notice.value = reason ?? props.texts.refused;
    if (props.editor.activeRevision !== rendered.value.activeRevision) review.value = true;
}

function uncertain(): void {
    notice.value = props.texts.uncertain;
}

function stage(then?: () => void): void {
    const current = version();
    if (isSaving.value || unconfirmed.value) return;
    notice.value = "";
    stageForm.send(
        rendered.value.save.url,
        { version: current, settings: form.value },
        crypto.randomUUID(),
        {
            onAccepted: () => {
                rendered.value = props.editor;
                form.value = draftOf(props.editor);
                then?.();
            },
            onRefused: refused,
            onUncertain: uncertain,
        },
        ["shown", "editor", "skills"],
    );
}

function applyStaged(): void {
    if (isApplying.value || unconfirmed.value) return;
    notice.value = "";
    applyForm.send(
        rendered.value.apply.url,
        version(),
        crypto.randomUUID(),
        {
            onAccepted: () => {
                applied.value = props.editor.activeRevision;
                rendered.value = props.editor;
                form.value = draftOf(props.editor);
                cancel();
            },
            onRefused: refused,
            onUncertain: uncertain,
        },
        ["shown", "editor", "skills"],
    );
}

function apply(): void {
    if (dirty.value) {
        stage(applyStaged);
        return;
    }

    applyStaged();
}

const isBusy = computed(() => isSaving.value || isApplying.value || stageForm.checkingReceipt.value || applyForm.checkingReceipt.value);
const cannotApply = computed(
    () => isBusy.value || unconfirmed.value !== undefined || hasBadChoice.value || stale.value || (!staged.value && !dirty.value),
);
const cannotSave = computed(
    () =>
        isBusy.value ||
        unconfirmed.value !== undefined ||
        hasBadChoice.value ||
        review.value ||
        rendered.value.activeRevision !== props.editor.activeRevision ||
        (!dirty.value && !stale.value),
);
const changed = (field: keyof Settings) =>
    editing.value && JSON.stringify(form.value[field]) !== JSON.stringify(active.value[field])
        ? props.texts.changed
        : undefined;
</script>

<template>
    <Reader compact :title="shown.label" :abstract="shown.description" data-profile-reader>
        <template #meta>{{ meta }}</template>
        <template #actions>
            <template v-if="editing">
                <Button size="sm" :disabled="isBusy" @click="cancel">{{ texts.cancel }}</Button>
                <Button v-if="unconfirmed" size="sm" variant="bordered" :pending="unconfirmed.checkingReceipt.value" @click="unconfirmed.retry">
                    Check profile change
                </Button>
                <Button size="sm" variant="bordered" :disabled="cannotSave" :pending="isSaving" @click="stage()">{{
                    texts.saveDraft
                }}</Button>
                <Button size="sm" variant="primary" :disabled="cannotApply" :pending="isApplying" @click="apply">
                    {{ isApplying ? texts.applying : say("apply", { revision: editor.activeRevision + 1 }) }}
                </Button>
            </template>
            <template v-else>
                <Button size="sm" variant="bordered" :href="editor.scriptAddress">{{ texts.editScript }}</Button>
                <Button size="sm" variant="primary" @click="begin">{{ texts.edit }}</Button>
            </template>
        </template>

        <template v-if="editing && (stale || notice || hasBadChoice)">
            <StatusBanner
                :title="stale ? texts.conflict : texts.notApplied"
                :detail="stale ? texts.conflictDetail : unconfirmed?.form.errors.command ?? (notice || texts.invalid)"
                :tone="stale ? 'warning' : 'danger'"
            >
                <template v-if="stale" #actions>
                    <Button size="sm" variant="bordered" @click="reload">{{
                        say("reload", { revision: editor.activeRevision })
                    }}</Button>
                </template>
            </StatusBanner>
        </template>
        <template v-else-if="staged">
            <StatusBanner
                :title="texts.staged"
                :detail="say('stagedDetail', { revision: editor.baseActiveRevision ?? editor.activeRevision })"
            >
                <template v-if="!editing" #actions
                    ><Button size="sm" variant="bordered" @click="begin">{{ texts.edit }}</Button></template
                >
            </StatusBanner>
        </template>
        <template v-else-if="editing && editor.isBuiltIn">
            <StatusBanner :title="texts.builtIn" :detail="texts.builtInDetail" />
        </template>

        <SettingGroup :label="texts.profile">
            <SettingItem :title="texts.name" :hint="texts.nameHint" :change-label="changed('label')">
                <template v-if="editing">
                    <Input v-model="form.label" :aria-label="texts.name" :disabled="isBusy" />
                </template>
                <template v-else>
                    <span>{{ shown.label }}</span>
                </template>
            </SettingItem>
            <SettingItem :title="texts.description" :hint="texts.descriptionHint" :change-label="changed('description')">
                <template v-if="editing">
                    <Textarea v-model="form.description" :aria-label="texts.description" :disabled="isBusy" :rows="2" />
                </template>
                <template v-else>
                    <span>{{ shown.description }}</span>
                </template>
            </SettingItem>
            <SettingItem :title="texts.key" :hint="texts.keyHint"
                ><code data-profile-key>{{ profile.key }}</code></SettingItem
            >
            <SettingItem :title="texts.type" :hint="texts.typeHint">{{ profile.type }}</SettingItem>
            <SettingItem
                :title="texts.work"
                :hint="profile.tierDescription ?? texts.workHint"
                :change-label="changed('preferredTier')"
            >
                <template v-if="editing">
                    <SegmentedControl
                        :label="texts.work"
                        :items="tiers"
                        :model-value="tierChoice"
                        :disabled="isBusy"
                        @update:model-value="chooseTier"
                    />
                </template>
                <template v-else>
                    <span>{{ profile.tier }}</span>
                </template>
            </SettingItem>
        </SettingGroup>
        <SettingGroup :label="texts.startsWith">
            <SettingItem
                :title="texts.preferredDriver"
                :hint="texts.driverHint"
                :change-label="changed('preferredDriver')"
            >
                <template v-if="editing">
                    <Select
                        :aria-label="texts.preferredDriver"
                        :model-value="selectedDriver ?? ''"
                        :disabled="isBusy"
                        :invalid="hasBadDriver"
                        :options="offeredDrivers"
                        @update:model-value="form.preferredDriver = { driver: $event || null }"
                    />
                </template>
                <template v-else>
                    <span>{{ driverLabel }}</span>
                </template>
            </SettingItem>
        </SettingGroup>
        <template v-for="driver in selectedDrivers" :key="driver.key">
            <ProfileDriverSettings
                :driver="driver"
                :editing="editing"
                :active="active.defaults.drivers.find((entry) => entry.driver === driver.key)"
                :texts="texts"
                :disabled="isBusy"
                :model-value="defaultsFor(driver.key)"
                @update:model-value="updateDriver"
            />
        </template>
        <template v-if="editing">
            <ProfileGrantSettings
                v-model="form.grants"
                :choices="editor.grantChoices"
                :active="active.grants"
                :editing="true"
                :locked="editor.isBuiltIn || isBusy"
                :texts="texts"
            />
        </template>
        <template v-else>
            <ProfileGrantSettings
                :model-value="active.grants"
                :choices="editor.grantChoices"
                :active="active.grants"
                :editing="false"
                :locked="editor.isBuiltIn"
                :texts="texts"
            />
        </template>
        <template v-if="skills">
            <ProfileSkillSettings
                :skills="skills"
                :model-value="editing ? form.skills : []"
                :editing="editing"
                :locked="editor.isBuiltIn || isBusy"
                :texts="texts"
                @update:model-value="form.skills = $event"
            />
        </template>
        <slot />
    </Reader>
    <template v-if="applied !== undefined">
        <ToastSurface class="fixed right-4 bottom-4 z-20" tone="success" role="status">
            <template #leading><Icon name="tick" :size="14" /></template>
            {{ say("applied", { revision: applied }) }}
        </ToastSurface>
    </template>
</template>
