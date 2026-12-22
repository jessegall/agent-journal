<script setup lang="ts">
import { ref } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Field from "@components/form/Field.vue";
import FieldLabel from "@components/form/FieldLabel.vue";
import Textarea from "@components/form/Textarea.vue";
import { translate } from "@shared/translate";
import { useImageChange } from "../../composables/imageChanges";

/**
 * A missing tool written in place: its name, the Dockerfile lines that install it and the command that checks it. Saved,
 * it stands in the catalogue under Custom.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    href: string;
    name: string;
}>();

const emit = defineEmits<{
    close: [];
}>();

// ----------[ State ]----------

const name = ref(props.name);
const lines = ref("RUN apt-get update && apt-get install -y --no-install-recommends ");
const check = ref("");

// ----------[ Composables ]----------

const { isSending, error, send } = useImageChange();

// ----------[ Methods ]----------

function save(): void {
    send(props.href, { name: name.value, lines: lines.value, check: check.value }, () => emit("close"));
}
</script>

<template>
    <form class="flex flex-col gap-3 rounded-card border border-line p-3" data-custom-tool @submit.prevent="save">
        <h3 class="font-semibold">{{ translate("toolkits.frontend.image_editor.new_tool") }}</h3>
        <Field v-model="name" :label="translate('toolkits.frontend.image_editor.tool_name')" />
        <div class="flex flex-col gap-1">
            <FieldLabel>{{ translate("toolkits.frontend.image_editor.dockerfile") }}</FieldLabel>
            <Textarea v-model="lines" :rows="4" grows />
        </div>
        <Field
            v-model="check"
            :label="translate('toolkits.frontend.image_editor.check')"
            :placeholder="translate('toolkits.frontend.image_editor.check_hint')"
        />
        <p v-if="error" class="text-small text-danger" role="alert">{{ error }}</p>
        <div class="flex justify-end gap-2">
            <GhostButton size="small" @click="emit('close')">
                {{ translate("toolkits.frontend.image_editor.cancel") }}
            </GhostButton>
            <PrimaryButton size="small" type="submit" :disabled="isSending">
                {{ translate("toolkits.frontend.image_editor.save") }}
            </PrimaryButton>
        </div>
    </form>
</template>
