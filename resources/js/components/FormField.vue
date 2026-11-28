<script setup lang="ts">
import { computed } from "vue";

interface Props {
    label?: string;
    name?: string;
    error?: string | string[];
    required?: boolean;
    hint?: string;
}

const props = withDefaults(defineProps<Props>(), {
    required: false,
});

const errorText = computed(() => {
    if (!props.error) return "";
    return Array.isArray(props.error) ? props.error[0] : props.error;
});

const hasError = computed(() => !!errorText.value);
</script>

<template>
    <div class="space-y-2">
        <label
            v-if="label"
            :for="name"
            class="block text-sm font-medium text-foreground"
        >
            {{ label }}
            <span v-if="required" class="text-red-600 dark:text-red-400">*</span>
        </label>

        <div class="relative">
            <slot />
        </div>

        <p v-if="errorText" class="text-sm text-red-600 dark:text-red-400 font-medium">
            {{ errorText }}
        </p>
        <p v-else-if="hint" class="text-sm text-muted-foreground">{{ hint }}</p>
    </div>
</template>
