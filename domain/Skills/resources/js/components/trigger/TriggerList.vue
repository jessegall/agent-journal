<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import IconButton from "@components/button/IconButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Toggle from "@components/form/Toggle.vue";
import Icon from "@components/icon/Icon.vue";
import { showToast } from "@shared/toasts";
import { translate } from "@shared/translate";
import type { TriggerFormData, TriggerPluralData } from "@generated/types/core";
import type { SkillTriggersData } from "@generated/types/skills";
import TriggerOpenRow from "./TriggerOpenRow.vue";
import type { PickedTrigger } from "@components/triggers/TriggerPicker.vue";
import TriggerRow from "./TriggerRow.vue";

/**
 * When a skill is read: its rows, each changed where it stands, and the way to add one.
 */

// ----------[ Types ]----------

type Open = {
    at: number;
    key: string | null;
    filled: Record<string, unknown>;
    version: number;
};

// ----------[ Setup ]----------

const props = defineProps<{
    triggers: SkillTriggersData;
    forms?: TriggerFormData[];
    plurals?: TriggerPluralData[];
}>();

// ----------[ State ]----------

const open = ref<Open | null>(null);
const errors = ref<Record<string, string>>({});
const isSaving = ref(false);
const showsOriginal = ref(false);
const isRestored = ref(false);

// ----------[ Computed ]----------

const isFixed = computed(() => props.triggers.saveHref === null);
const savedRows = computed(() => props.triggers.rows.map((row) => row.row));
const isNew = computed(() => open.value?.at === props.triggers.rows.length);

// ----------[ Methods ]----------

function openRow(at: number, key: string | null, filled: Record<string, unknown>): void {
    errors.value = {};
    open.value = { at, key, filled, version: props.triggers.version };
    loadForms();
}

function loadForms(): void {
    if (props.forms === undefined) router.reload({ only: ["triggerForms"] });
}

function openSaved(at: number): void {
    const row = props.triggers.rows[at];

    openRow(at, row.isAvailable ? row.key : null, row.row);
}

function add(): void {
    openRow(props.triggers.rows.length, null, {});
}

function pick(picked: PickedTrigger): void {
    if (!open.value) return;

    const kept = open.value.filled.onlyFor === undefined ? {} : { onlyFor: open.value.filled.onlyFor };

    open.value = { ...open.value, key: picked.form.key, filled: { ...picked.filled, ...kept } };
}

function close(): void {
    open.value = null;
    errors.value = {};
}

function save(row: Record<string, unknown>): void {
    if (!open.value) return;

    const rows = [...savedRows.value];

    rows[open.value.at] = row;
    post(rows, open.value.version);
}

function remove(at: number): void {
    const before = savedRows.value;

    post(
        before.filter((_, position) => position !== at),
        props.triggers.version,
        () => offerUndo(before),
    );
}

function offerUndo(rows: Record<string, unknown>[]): void {
    showToast(translate("skills.frontend.triggers.removed"), "info", {
        label: translate("skills.frontend.triggers.undo"),
        run: () => post(rows, props.triggers.version),
    });
}

function share(at: number): void {
    const rows = savedRows.value.map((row, position) => {
        if (position !== at) return row;

        const { onlyFor: _, ...shared } = row;

        return shared;
    });

    post(rows, props.triggers.version);
}

function post(rows: Record<string, unknown>[], version: number, done: () => void = () => {}): void {
    if (props.triggers.saveHref === null) return;

    isSaving.value = true;
    router.post(props.triggers.saveHref, { triggers: rows, triggerVersion: version } as never, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            close();
            done();
        },
        onError: (refused) => (errors.value = refused),
        onFinish: () => (isSaving.value = false),
    });
}

function reload(): void {
    router.reload({
        only: ["triggers"],
        onSuccess: () => {
            errors.value = {};

            if (open.value) open.value = { ...open.value, version: props.triggers.version };
        },
    });
}

function setAtStart(isAtStart: boolean): void {
    if (props.triggers.saveHref === null) return;

    router.post(
        props.triggers.saveHref,
        { required: isAtStart ? "1" : "0" },
        { preserveState: true, preserveScroll: true },
    );
}

function restore(href: string): void {
    router.post(href, {}, { preserveState: true, preserveScroll: true, onSuccess: () => (isRestored.value = true) });
    showsOriginal.value = false;
}

function undo(href: string): void {
    router.post(href, {}, { preserveState: true, preserveScroll: true, onSuccess: () => (isRestored.value = false) });
}
</script>

<template>
    <section class="px-2" data-trigger-list>
        <h3 class="m-0 px-2 pt-5 pb-1 text-small font-normal text-text-3">
            {{ translate("skills.frontend.triggers.heading") }}
        </h3>
        <ul class="m-0 -mx-1 flex list-none flex-col p-0">
            <li class="flex gap-2.25 px-2.75 py-1 max-sm:py-2.25" data-trigger-start>
                <Icon name="start" class="mt-1.25 flex-none text-text-3" />
                <div class="min-w-0 flex-1">
                    <div class="text-small leading-6">{{ translate("skills.frontend.triggers.at_start") }}</div>
                    <div v-if="triggers.isAtStart" class="text-small text-text-3">
                        {{ translate("skills.frontend.triggers.already") }}
                    </div>
                </div>
                <Toggle
                    :model-value="triggers.isAtStart"
                    :label="translate('skills.frontend.triggers.at_start')"
                    :disabled="isFixed"
                    @update:model-value="setAtStart"
                />
            </li>
            <template v-for="(row, at) in triggers.rows" :key="at">
                <template v-if="open?.at !== at">
                    <TriggerRow
                        :row="row"
                        :is-quiet="triggers.isAtStart"
                        :is-fixed="isFixed"
                        @open="openSaved(at)"
                        @remove="remove(at)"
                        @share="share(at)"
                    />
                </template>
                <TriggerOpenRow
                    v-else
                    :chosen="open.key"
                    :filled="open.filled"
                    :forms="forms"
                    :plurals="plurals"
                    :errors="errors"
                    :is-saving="isSaving"
                    @pick="pick"
                    @save="save"
                    @close="close"
                    @remove="remove(at)"
                    @reload="reload"
                    @change="openRow(at, null, open.filled)"
                />
            </template>
            <TriggerOpenRow
                v-if="open && isNew"
                :chosen="open.key"
                :filled="open.filled"
                :forms="forms"
                :plurals="plurals"
                :errors="errors"
                :is-saving="isSaving"
                is-new
                @pick="pick"
                @save="save"
                @close="close"
                @reload="reload"
                @change="openRow(open.at, null, open.filled)"
            />
            <li v-else-if="!isFixed" class="flex items-center pr-3">
                <button
                    type="button"
                    class="flex flex-1 items-center gap-2.25 px-2.75 py-1 max-sm:py-2.25"
                    data-trigger-add
                    @click="add"
                >
                    <Icon name="plus" class="text-text-3" />
                    <span class="text-small leading-6 text-text-2">
                        {{ translate("skills.frontend.triggers.add") }}
                    </span>
                </button>
                <button
                    v-if="isRestored && triggers.undoHref"
                    type="button"
                    class="text-small text-text-3"
                    data-trigger-undo
                    @click="undo(triggers.undoHref)"
                >
                    {{ translate("skills.frontend.triggers.undo") }}
                </button>
                <button
                    v-else-if="triggers.restoreHref"
                    type="button"
                    class="text-small text-text-3"
                    data-trigger-original
                    @click="showsOriginal = !showsOriginal"
                >
                    {{ translate("skills.frontend.triggers.show_original") }}
                </button>
            </li>
            <li v-if="showsOriginal && triggers.restoreHref" class="mt-1 rounded-xl border border-border-2 bg-raised">
                <div class="flex items-center gap-2.25 px-2.75 py-1">
                    <Icon name="clock" class="text-text-3" />
                    <span class="min-w-0 flex-1 text-small">{{ translate("skills.frontend.triggers.original") }}</span>
                    <IconButton
                        icon="close"
                        size="sm"
                        :label="translate('core.frontend.triggers.close')"
                        @click="showsOriginal = false"
                    />
                </div>
                <ul class="m-0 list-none p-0">
                    <TriggerRow
                        v-for="(row, position) in triggers.original"
                        :key="position"
                        :row="row"
                        is-quiet
                        is-fixed
                    />
                </ul>
                <div class="flex justify-end border-t border-border p-2">
                    <SecondaryButton size="small" data-trigger-restore @click="restore(triggers.restoreHref)">
                        {{ translate("skills.frontend.triggers.restore") }}
                    </SecondaryButton>
                </div>
            </li>
        </ul>
    </section>
</template>
