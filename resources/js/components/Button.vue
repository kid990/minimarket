<script setup lang="ts">
import { computed } from "vue";
import { cva, type VariantProps } from "class-variance-authority";
import { cn } from "@/utils/cn";

const buttonVariants = cva(
    "inline-flex items-center justify-center gap-2 rounded-md font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed",
    {
        variants: {
            variant: {
                default:
                    "bg-primary text-primary-foreground hover:bg-primary/90 active:bg-primary/80",
                secondary:
                    "bg-secondary text-secondary-foreground hover:bg-secondary/80 active:bg-secondary/70",
                success:
                    "bg-success text-success-foreground hover:bg-success/90 active:bg-success/80",
                destructive:
                    "bg-destructive text-destructive-foreground hover:bg-destructive/90 active:bg-destructive/80",
                outline:
                    "border border-input bg-background hover:bg-accent hover:text-accent-foreground",
                ghost: "hover:bg-accent hover:text-accent-foreground",
            },
            size: {
                sm: "px-3 py-1 text-sm",
                default: "px-4 py-2 text-base",
                lg: "px-6 py-3 text-lg",
                icon: "w-10 h-10 p-0",
            },
        },
        defaultVariants: {
            variant: "default",
            size: "default",
        },
    },
);

interface Props extends /* @vue-ignore */ VariantProps<typeof buttonVariants> {
    as?: string;
    disabled?: boolean;
    loading?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    as: "button",
    variant: "default",
    size: "default",
    disabled: false,
    loading: false,
});

const computedClass = computed(() =>
    cn(buttonVariants({ variant: props.variant, size: props.size })),
);
</script>

<template>
    <component
        :is="as"
        :class="computedClass"
        :disabled="disabled || loading"
        v-bind="$attrs"
    >
        <span
            v-if="loading"
            class="inline-block w-4 h-4 border-2 border-current border-t-transparent rounded-full animate-spin"
        />
        <slot />
    </component>
</template>
