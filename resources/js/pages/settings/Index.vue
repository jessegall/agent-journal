<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import TitledSection from "@components/display/TitledSection.vue";
import SettingItem from "@components/display/SettingItem.vue";
import Input from "@components/form/Input.vue";
import Toggle from "@components/form/Toggle.vue";
import PageHeader from "@components/reader/PageHeader.vue";
import { reset, update } from "@/routes/settings";
import type { SettingData, SettingsPage } from "@/generated/types/core";

/**
 * The settings page: every part of the journal's settings as a group, each setting with its control. A switch saves as
 * it is flipped; a text or number saves with its button; a changed setting can go back to its default.
 */
const props = defineProps<SettingsPage>();

const forms = Object.fromEntries(
    props.groups
        .flatMap((group) => group.settings)
        .map((setting) => [setting.key, useForm({ value: String(setting.value) })]),
);

function save(setting: SettingData): void {
    forms[setting.key]!.post(update.url(setting.key), { preserveScroll: true });
}

function flip(setting: SettingData, isOn: boolean): void {
    router.post(update.url(setting.key), { value: isOn ? "1" : "0" }, { preserveScroll: true });
}

function resetToDefault(setting: SettingData): void {
    router.post(reset.url(setting.key), {}, { preserveScroll: true });
}
</script>

<template>
    <div class="h-full overflow-y-auto" data-settings-page>
        <PageHeader :title="title">
            <template #actions>
                <Button variant="bordered" size="sm" :href="setupsHref" data-settings-setups>{{ setupsLabel }}</Button>
            </template>
        </PageHeader>
        <div class="flex max-w-190 flex-col gap-6 px-5.5 py-4.5">
            <template v-for="group in groups" :key="group.title">
                <TitledSection :title="group.title" :level="2" data-setting-group>
                    <template v-for="setting in group.settings" :key="setting.key">
                        <SettingItem :title="setting.label" :data-setting="setting.key">
                            <div class="flex items-center gap-2">
                                <template v-if="setting.type === 'switch'">
                                    <Toggle
                                        :label="setting.label"
                                        :model-value="setting.value === true"
                                        @update:model-value="flip(setting, $event)"
                                    />
                                </template>
                                <template v-else>
                                    <form class="flex items-center gap-2" @submit.prevent="save(setting)">
                                        <Input
                                            v-model="forms[setting.key]!.value"
                                            :aria-label="setting.label"
                                            class="w-40"
                                        />
                                        <Button type="submit" size="small" :pending="forms[setting.key]!.processing">{{
                                            saveLabel
                                        }}</Button>
                                    </form>
                                </template>
                                <template v-if="setting.isChanged">
                                    <Button
                                        size="small"
                                        variant="ghost"
                                        data-setting-reset
                                        @click="resetToDefault(setting)"
                                        >{{ resetLabel }}</Button
                                    >
                                </template>
                            </div>
                            <template v-if="forms[setting.key]!.errors.value">
                                <p role="alert" class="text-small text-danger">
                                    {{ forms[setting.key]!.errors.value }}
                                </p>
                            </template>
                        </SettingItem>
                    </template>
                </TitledSection>
            </template>
        </div>
    </div>
</template>
