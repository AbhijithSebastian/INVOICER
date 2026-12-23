<template>
  <div class="grid grid-cols-12 gap-5 mt-2 mb-6 md:gap-6 lg:gap-7 md:mb-8">
    <!-- Section: Customer Details -->
    <div class="col-span-12 lg:col-span-6 p-4 border glass rounded-xl md:p-6 flex flex-col gap-3.5">
      <div class="pb-2.5 border-b border-line-light text-xs font-semibold uppercase tracking-wide text-muted">
        {{ $t('document_form.customer_details') }}
      </div>

      <div
        class="inline-flex rounded-lg border border-line-default bg-surface p-1 w-fit"
        role="group"
        :aria-label="$t('document_form.customer_type')"
      >
        <button
          type="button"
          class="px-3 py-1.5 text-xs font-medium rounded-md transition"
          :class="!estimateStore.newEstimate.is_walk_in
            ? 'bg-primary-600 text-white shadow-xs'
            : 'text-muted hover:text-heading'"
          :disabled="isLoading"
          @click="setWalkInMode(false)"
        >
          {{ $t('document_form.existing_customer') }}
        </button>
        <button
          type="button"
          class="px-3 py-1.5 text-xs font-medium rounded-md transition"
          :class="estimateStore.newEstimate.is_walk_in
            ? 'bg-primary-600 text-white shadow-xs'
            : 'text-muted hover:text-heading'"
          :disabled="isLoading"
          @click="setWalkInMode(true)"
        >
          {{ $t('document_form.new_unregistered_customer') }}
        </button>
      </div>

      <template v-if="!estimateStore.newEstimate.is_walk_in">
        <BaseCustomerSelectPopup
          :valid="v.customer_id ?? emptyValidation"
          :content-loading="isLoading"
          type="estimate"
        />
        <BaseInputGroup
          :label="$t('document_form.customer_gstin')"
          :content-loading="isLoading"
        >
          <BaseInput
            v-model="estimateStore.newEstimate.customer_tax_id"
            :placeholder="$t('document_form.customer_gstin_placeholder')"
            :content-loading="isLoading"
          />
        </BaseInputGroup>
      </template>

      <BaseInputGrid v-else>
        <BaseInputGroup
          :label="$t('document_form.customer_name')"
          :content-loading="isLoading"
          required
          :error="v.customer_name?.$error && v.customer_name.$errors[0]?.$message"
        >
          <BaseInput
            v-model="estimateStore.newEstimate.customer_name"
            :placeholder="$t('document_form.customer_name_placeholder')"
            :content-loading="isLoading"
            :invalid="v.customer_name?.$error"
            @input="v.customer_name?.$touch()"
          />
        </BaseInputGroup>

        <BaseInputGroup
          :label="$t('document_form.email_optional')"
          :content-loading="isLoading"
          :error="v.customer_email?.$error && v.customer_email.$errors[0]?.$message"
        >
          <BaseInput
            v-model="estimateStore.newEstimate.customer_email"
            type="email"
            :placeholder="$t('document_form.email_placeholder')"
            :content-loading="isLoading"
            :invalid="v.customer_email?.$error"
            @input="v.customer_email?.$touch()"
          />
        </BaseInputGroup>

        <BaseInputGroup
          :label="$t('document_form.phone_optional')"
          :content-loading="isLoading"
        >
          <BaseInput
            v-model="estimateStore.newEstimate.customer_phone"
            placeholder="+91 ..."
            :content-loading="isLoading"
          />
        </BaseInputGroup>

        <BaseInputGroup
          :label="$t('document_form.gst_tax_id_optional')"
          :content-loading="isLoading"
        >
          <BaseInput
            v-model="estimateStore.newEstimate.customer_tax_id"
            :placeholder="$t('document_form.gst_tax_id_placeholder')"
            :content-loading="isLoading"
          />
        </BaseInputGroup>

        <BaseInputGroup
          :label="$t('document_form.billing_address_optional')"
          :content-loading="isLoading"
          class="col-span-full"
        >
          <BaseTextarea
            v-model="estimateStore.newEstimate.customer_billing_address"
            rows="2"
            :placeholder="$t('document_form.billing_address_placeholder')"
            :content-loading="isLoading"
          />
        </BaseInputGroup>
      </BaseInputGrid>

      <SectionExtraFields
        :store="estimateStore"
        store-prop="newEstimate"
        section="customer_details"
        :is-loading="isLoading"
      />
    </div>

    <!-- Section: Header & Document Meta -->
    <BaseInputGrid
      class="col-span-12 p-4 border lg:col-span-6 glass rounded-xl md:p-6"
    >
      <div class="pb-2.5 border-b border-line-light text-xs font-semibold uppercase tracking-wide text-muted col-span-full">
        {{ $t('document_form.header_meta') }}
      </div>

      <BaseInputGroup
        :label="$t('reports.estimates.estimate_date')"
        :content-loading="isLoading"
        required
        :error="v.estimate_date?.$error && v.estimate_date.$errors[0]?.$message"
      >
        <BaseDatePicker
          v-model="estimateStore.newEstimate.estimate_date"
          :content-loading="isLoading"
          :calendar-button="true"
          calendar-button-icon="calendar"
        />
      </BaseInputGroup>

      <BaseInputGroup
        :label="$t('estimates.expiry_date')"
        :content-loading="isLoading"
      >
        <BaseDatePicker
          v-model="estimateStore.newEstimate.expiry_date"
          :content-loading="isLoading"
          :calendar-button="true"
          calendar-button-icon="calendar"
        />
      </BaseInputGroup>

      <BaseInputGroup
        :label="$t('estimates.estimate_number')"
        :content-loading="isLoading"
        required
        :error="
          v.estimate_number?.$error && v.estimate_number.$errors[0]?.$message
        "
      >
        <BaseInput
          v-model="estimateStore.newEstimate.estimate_number"
          :content-loading="isLoading"
        />
      </BaseInputGroup>

      <BaseInputGroup
        :label="$t('document_form.po_reference')"
        :content-loading="isLoading"
      >
        <BaseInput
          v-model="estimateStore.newEstimate.po_number"
          :placeholder="$t('document_form.po_reference_placeholder')"
          :content-loading="isLoading"
        />
      </BaseInputGroup>

      <BaseInputGroup
        :label="$t('document_form.document_label')"
        :content-loading="isLoading"
      >
        <BaseInput
          v-model="estimateStore.newEstimate.document_label"
          :placeholder="$t('document_form.document_label_estimate_placeholder')"
          :content-loading="isLoading"
        />
      </BaseInputGroup>

      <BaseInputGroup
        :label="$t('document_form.sender_pan_cin')"
        :content-loading="isLoading"
      >
        <BaseInput
          v-model="estimateStore.newEstimate.sender_pan_cin"
          :placeholder="$t('document_form.sender_pan_cin_placeholder')"
          :content-loading="isLoading"
        />
      </BaseInputGroup>

      <ExchangeRateConverter
        :store="estimateStore"
        store-prop="newEstimate"
        :v="v"
        :is-loading="isLoading"
        :is-edit="isEdit"
        :customer-currency="estimateStore.newEstimate.currency_id"
      />
      <!-- Document-level custom fields sit with the number and the dates:
           they are attributes of the document, not a separate section. -->
      <CustomFieldInput
        v-for="field in customFields"
        :key="field.id"
        :custom-field-scope="customFieldScope"
        :field="field"
      />

      <SectionExtraFields
        :store="estimateStore"
        store-prop="newEstimate"
        section="header_meta"
        :is-loading="isLoading"
      />
    </BaseInputGrid>

    <!-- Section: Payments & Regularity -->
    <BaseInputGrid
      class="col-span-12 p-4 border lg:col-span-6 glass rounded-xl md:p-6"
    >
      <div class="pb-2.5 border-b border-line-light text-xs font-semibold uppercase tracking-wide text-muted col-span-full">
        {{ $t('document_form.payments_regularity') }}
      </div>

      <BaseInputGroup
        :label="$t('document_form.payment_method')"
        :content-loading="isLoading"
      >
        <BaseInput
          v-model="estimateStore.newEstimate.payment_method"
          :placeholder="$t('document_form.payment_method_placeholder')"
          :content-loading="isLoading"
        />
      </BaseInputGroup>

      <BaseInputGroup
        :label="$t('document_form.payment_terms')"
        :content-loading="isLoading"
      >
        <BaseInput
          v-model="estimateStore.newEstimate.payment_terms"
          :placeholder="$t('document_form.payment_terms_placeholder')"
          :content-loading="isLoading"
        />
      </BaseInputGroup>

      <BaseInputGroup
        :label="$t('document_form.regularity')"
        :content-loading="isLoading"
      >
        <BaseInput
          v-model="estimateStore.newEstimate.regularity"
          :placeholder="$t('document_form.regularity_placeholder')"
          :content-loading="isLoading"
        />
      </BaseInputGroup>

      <BaseInputGroup
        :label="$t('document_form.upi_id')"
        :content-loading="isLoading"
      >
        <BaseInput
          v-model="estimateStore.newEstimate.upi_id"
          :placeholder="$t('document_form.upi_id_placeholder')"
          :content-loading="isLoading"
        />
      </BaseInputGroup>

      <SectionExtraFields
        :store="estimateStore"
        store-prop="newEstimate"
        section="payments_regularity"
        :is-loading="isLoading"
      />
    </BaseInputGrid>

    <!-- Section: Signatory -->
    <BaseInputGrid
      class="col-span-12 p-4 border lg:col-span-6 glass rounded-xl md:p-6"
    >
      <div class="pb-2.5 border-b border-line-light text-xs font-semibold uppercase tracking-wide text-muted col-span-full">
        {{ $t('document_form.totals_signatory') }}
      </div>

      <BaseInputGroup
        :label="$t('document_form.signatory')"
        :content-loading="isLoading"
        :help-text="$t('document_form.signatory_help')"
      >
        <select
          v-model="estimateStore.newEstimate.signatory_id"
          :aria-label="$t('document_form.signatory')"
          class="w-full rounded-lg border border-line-default bg-surface px-3 py-2 text-sm text-heading focus:outline-none"
          :disabled="isLoading"
          @change="onSignatoryChange"
        >
          <option :value="null">{{ $t('document_form.signatory_default') }}</option>
          <option
            v-for="item in estimateStore.signatories"
            :key="item.id"
            :value="item.id"
          >
            {{ item.name }}{{ item.designation ? ' / ' + item.designation : '' }}{{ item.enabled ? '' : ' ' + $t('document_form.inactive_suffix') }}
          </option>
        </select>
      </BaseInputGroup>

      <div class="flex flex-wrap items-center gap-4">
        <label class="inline-flex items-center gap-2 rounded-md border border-line-default bg-surface p-2 cursor-pointer">
          <input
            v-model="effectiveShowSignature"
            type="checkbox"
            class="h-4 w-4"
          >
          <span class="text-sm text-body">{{ $t('document_form.show_signature') }}</span>
        </label>
        <label class="inline-flex items-center gap-2 rounded-md border border-line-default bg-surface p-2 cursor-pointer">
          <input
            v-model="effectiveShowSeal"
            type="checkbox"
            class="h-4 w-4"
          >
          <span class="text-sm text-body">{{ $t('document_form.show_seal') }}</span>
        </label>
      </div>

      <BaseInputGroup
        :label="$t('document_form.signatory_name_override')"
        :content-loading="isLoading"
      >
        <BaseInput
          v-model="estimateStore.newEstimate.signatory_name"
          :placeholder="$t('document_form.signatory_name_override_placeholder')"
          :content-loading="isLoading"
        />
      </BaseInputGroup>

      <BaseInputGroup
        :label="$t('document_form.signatory_designation_override')"
        :content-loading="isLoading"
      >
        <BaseInput
          v-model="estimateStore.newEstimate.signatory_designation"
          :placeholder="$t('document_form.signatory_designation_override_placeholder')"
          :content-loading="isLoading"
        />
      </BaseInputGroup>
    </BaseInputGrid>
  </div>
</template>

<script setup lang="ts">
import { computed, watch } from 'vue'
import { ExchangeRateConverter, SectionExtraFields } from '../../../shared/document-form'
import { useEstimateStore } from '../store'
import { useCompanyStore } from '@/scripts/stores/company.store'
import CustomFieldInput from '@/scripts/features/shared/custom-fields/CustomFieldInput.vue'
import { useCustomFields } from '@/scripts/features/shared/custom-fields/use-custom-fields'

interface ValidationField {
  $error: boolean
  $errors: Array<{ $message: string }>
  $touch: () => void
}

interface Props {
  v: Record<string, ValidationField>
  isLoading?: boolean
  isEdit?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  isLoading: false,
  isEdit: false,
})

const estimateStore = useEstimateStore()
const companyStore = useCompanyStore()
const customFieldScope = 'newEstimate'
const emptyValidation: ValidationField = { $error: false, $errors: [], $touch: () => {} }

function setWalkInMode(walkIn: boolean): void {
  estimateStore.newEstimate.is_walk_in = walkIn
  if (walkIn) {
    estimateStore.newEstimate.customer = null
    estimateStore.newEstimate.customer_id = null
    if (!estimateStore.newEstimate.currency_id && companyStore.selectedCompanyCurrency) {
      estimateStore.newEstimate.currency_id = companyStore.selectedCompanyCurrency.id
      estimateStore.newEstimate.selectedCurrency = companyStore.selectedCompanyCurrency as unknown as Record<string, unknown>
    }
  } else {
    estimateStore.newEstimate.customer_name = null
    estimateStore.newEstimate.customer_email = null
    estimateStore.newEstimate.customer_phone = null
    estimateStore.newEstimate.customer_billing_address = null
  }
}

const selectedSignatory = computed(() => {
  const id = estimateStore.newEstimate.signatory_id
  if (id) {
    return estimateStore.signatories.find((item) => item.id === id) ?? null
  }
  return estimateStore.signatories.find((item) => item.enabled) ?? null
})

const effectiveShowSignature = computed<boolean>({
  get: () => estimateStore.newEstimate.show_signature ?? selectedSignatory.value?.show_signature ?? true,
  set: (value: boolean) => { estimateStore.newEstimate.show_signature = value },
})

const effectiveShowSeal = computed<boolean>({
  get: () => estimateStore.newEstimate.show_seal ?? selectedSignatory.value?.show_seal ?? false,
  set: (value: boolean) => { estimateStore.newEstimate.show_seal = value },
})

watch(selectedSignatory, (signatory) => {
  if (!signatory) return
  if (estimateStore.newEstimate.show_signature === null || estimateStore.newEstimate.show_signature === undefined) {
    estimateStore.newEstimate.show_signature = signatory.show_signature
  }
  if (estimateStore.newEstimate.show_seal === null || estimateStore.newEstimate.show_seal === undefined) {
    estimateStore.newEstimate.show_seal = signatory.show_seal
  }
}, { immediate: true })

function onSignatoryChange(): void {
  if (estimateStore.newEstimate.signatory_id === '') {
    estimateStore.newEstimate.signatory_id = null
  }
  const signatory = selectedSignatory.value
  if (!signatory) return
  estimateStore.newEstimate.show_signature = signatory.show_signature
  estimateStore.newEstimate.show_seal = signatory.show_seal
}

const customFields = useCustomFields({
  store: estimateStore,
  storeProp: 'newEstimate',
  type: 'Estimate',
  isEdit: () => props.isEdit === true,
})
</script>
