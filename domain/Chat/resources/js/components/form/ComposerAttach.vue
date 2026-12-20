<script setup lang="ts">
import { useTemplateRef } from "vue";
import IconButton from "@components/button/IconButton.vue";
import Input from "@components/form/Input.vue";
import { translate } from "@shared/translate";

/**
 * The paperclip of a message field, which lets you choose pictures and files.
 */

// ----------[ Setup ]----------

const emit = defineEmits<{
    add: [files: File[]];
}>();

const ICON_SIZE = 18;

// ----------[ State ]----------

const picker = useTemplateRef<InstanceType<typeof Input>>("picker");
</script>

<template>
    <IconButton
        icon="attach"
        size="lg"
        :icon-size="ICON_SIZE"
        :label="translate('chat.frontend.form.composer.attach_files')"
        data-chat-attach
        @click.stop="picker?.openFilePicker()"
    />
    <Input ref="picker" file multiple class="hidden" data-chat-file-picker @files="emit('add', $event)" />
</template>
