<script setup lang="ts">
import { computed } from "vue";
import { Package } from "@lucide/vue";

interface Props {
    src?: string | null;
    alt: string;
    size?: "sm" | "md" | "lg";
}

const props = withDefaults(defineProps<Props>(), {
    src: null,
    size: "sm",
});

const sizeClass = computed(() => {
    const sizes = {
        sm: "h-10 w-10",
        md: "h-14 w-14",
        lg: "h-16 w-16",
    };

    return sizes[props.size];
});

const paddingClass = computed(() =>
    props.size === "sm" ? "p-0.5" : "p-1",
);
</script>

<template>
    <div
        :class="[
            'flex shrink-0 items-center justify-center overflow-hidden rounded-lg border border-border bg-white',
            sizeClass,
        ]"
    >
        <img
            v-if="src"
            :src="src"
            :alt="alt"
            loading="lazy"
            :class="['h-full w-full object-contain', paddingClass]"
        />
        <Package v-else class="h-4 w-4 text-muted-foreground" />
    </div>
</template>
