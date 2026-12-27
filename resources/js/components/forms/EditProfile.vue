<script setup lang="ts">
import type { ProfileUpdateRequest } from '@/types/requests';
import type { ProfileResource } from '@/types/resources';
import type { FormField } from '@aminnausin/cedar-ui';

import { FormInput, FormLabel, FormErrorList } from '@/components/cedar-ui/form';
import { handleEditProfileImages } from '@/service/profile/profileActions';
import { ButtonBase, ButtonForm } from '@/components/cedar-ui/button';
import { useDateFieldModel } from '@/components/cedar-ui/date-picker/useDateFieldModel';
import { FormNumberField } from '@/components/cedar-ui/number-field';
import { updateProfile } from '@/service/profile/profileAPI';
import { FormTextArea } from '@/components/cedar-ui/textarea';
import { DatePicker } from '@/components/cedar-ui/date-picker';
import { reactive } from 'vue';
import { useAuth } from '@/composables/auth/useAuth';
import { toast } from '@aminnausin/cedar-ui';

import ModalFormFooter from '@/components/forms/ModalFormFooter.vue';
import ProIconsPhoto from '@/components/icons/ProIconsPhoto.vue';
import useForm from '@/composables/useForm';

const emit = defineEmits(['handleFinish']);
const props = defineProps<{ profile: ProfileResource }>();

const { isAdmin } = useAuth();

const fields = reactive<FormField[]>([
    {
        name: 'display_name',
        text: 'Display Name',
        type: 'text',
        required: false,
        value: props.profile.display_name,
        default: '',
        placeholder: props.profile.name,
        max: 255,
    },
    {
        name: 'bio',
        text: 'Bio',
        type: 'textArea',
        value: props.profile.bio,
        placeholder: '',
        default: '',
        max: 1000,
    },
]);

const form = useForm<ProfileUpdateRequest>({
    display_name: props.profile.display_name ?? null,
    bio: props.profile.bio ?? null,
});

const handleSubmit = () => {
    form.submit(
        (fields) => {
            return updateProfile({ ...fields }, isAdmin ? props.profile.id : undefined);
        },
        {
            onSuccess: (response) => {
                emit('handleFinish', response?.data);
                toast.add('Success', { type: 'success', description: 'Edit submittsaved!', life: 3000 });
            },
            onError: () => {
                toast.add('Error', { type: 'danger', description: 'Unable to update profile.', life: 3000 });
            },
        },
    );
};
</script>

<template>
    <form class="flex flex-col flex-wrap gap-4 text-sm sm:flex-row sm:justify-between" @submit.prevent="handleSubmit">
        <div v-for="(field, index) in fields.filter((itm) => !(itm.disabled && !itm.value))" :key="index" class="w-full" :class="field.class">
            <FormLabel :for="field.name" :text="field.text" :subtext="field.subtext" />

            <FormTextArea v-if="field.type === 'textArea'" v-model="form.fields[field.name]" :field="field" />
            <DatePicker v-else-if="field.type === 'date'" v-model="useDateFieldModel(form, field.name).value" :field="field" />
            <FormNumberField v-else-if="field.type === 'number'" v-model="form.fields[field.name]" :field="field" />
            <FormInput v-else v-model="form.fields[field.name]" :field="field" />

            <FormErrorList :errors="form.errors" :field-name="field.name" />
        </div>

        <ModalFormFooter class="*:h-9">
            <ButtonBase
                variant="transparent"
                type="button"
                class="text-foreground-2 hover:text-foreground-0 xs:-ms-1 xs:mr-auto xs:max-h-none xs:px-1 max-h-6 gap-1.5 p-0 text-xs transition-colors"
                @click="() => handleEditProfileImages(props.profile)"
            >
                <ProIconsPhoto class="size-4" />
                Edit Images
            </ButtonBase>
            <ButtonForm variant="reset" :disabled="form.processing" @click="$emit('handleFinish')">Cancel</ButtonForm>
            <ButtonForm variant="submit" :disabled="form.processing" @click="handleSubmit">Save</ButtonForm>
        </ModalFormFooter>
    </form>
</template>
