<template>
  <div class="grid grid-cols-12 gap-5 mt-2 mb-6 md:gap-6 lg:gap-7 md:mb-8">
    <!-- Section: Customer Details -->
    <div class="col-span-12 lg:col-span-6 p-4 border glass rounded-xl md:p-6 flex flex-col gap-3.5">
      <div class="pb-2.5 border-b border-line-light text-xs font-semibold uppercase tracking-wide text-muted">
        {{ $t('document_form.customer_details') }}
      </div>

      <!-- Walk-In vs Existing Customer Toggle -->
      <div
        class="inline-flex rounded-lg border border-line-default bg-surface p-1 w-fit"
        role="group"
        :aria-label="$t('document_form.customer_type')"
      >
        <button
          type="button"
          class="px-3 py-1.5 text-xs font-medium rounded-md transition"
          :class="!invoiceStore.newInvoice.is_walk_in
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
          :class="invoiceStore.newInvoice.is_walk_in
            ? 'bg-primary-600 text-white shadow-xs'
            : 'text-muted hover:text-heading'"
          :disabled="isLoading"
          @click="setWalkInMode(true)"
        >
          {{ $t('document_form.new_unregistered_customer') }}
        </button>
      </div>

      <template v-if="!invoiceStore.newInvoice.is_walk_in">
        <BaseCustomerSelectPopup
          :valid="v.customer_id ?? emptyValidation"
          :content-loading="isLoading"
          type="invoice"
        />
        <BaseInputGroup
          :label="$t('document_form.customer_gstin')"
          :content-loading="isLoading"
        >
          <BaseInput
            v-model="invoiceStore.newInvoice.customer_tax_id"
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
            v-model="invoiceStore.newInvoice.customer_name"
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
            v-model="invoiceStore.newInvoice.customer_email"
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
            v-model="invoiceStore.newInvoice.customer_phone"
            placeholder="+91 ..."
            :content-loading="isLoading"
          />
        </BaseInputGroup>

        <BaseInputGroup
          :label="$t('document_form.gst_tax_id_optional')"
          :content-loading="isLoading"
        >
          <BaseInput
            v-model="invoiceStore.newInvoice.customer_tax_id"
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
            v-model="invoiceStore.newInvoice.customer_billing_address"
            rows="2"
            :placeholder="$t('document_form.billing_address_placeholder')"
            :content-loading="isLoading"
          />
        </BaseInputGroup>
      </BaseInputGrid>

      <SectionExtraFields
        :store="invoiceStore"
        store-prop="newInvoice"
        section="customer_details"
        :is-loading="isLoading"
      />
    </div>

    <RecurringFields
      v-if="isRecurring"
      :is-loading="isLoading"
      :is-edit="isEdit"
      :custom-fields="customFields"
      :custom-field-scope="customFieldScope"
    />

    <!-- Section: Header & Document Meta -->
    <BaseInputGrid
      v-else
      class="col-span-12 p-4 border lg:col-span-6 glass rounded-xl md:p-6"
    >
      <div class="pb-2.5 border-b border-line-light text-xs font-semibold uppercase tracking-wide text-muted col-span-full">
        {{ $t('document_form.header_meta') }}
      </div>

      <BaseInputGroup
        :label="documentType === 'ESTIMATE' ? $t('reports.estimates.estimate_date') : $t('invoices.invoice_date')"
        :content-loading="isLoading"
        required
        :error="v.invoice_date?.$error && v.invoice_date.$errors[0]?.$message"
      >
        <BaseDatePicker
          v-model="invoiceStore.newInvoice.invoice_date"
          :content-loading="isLoading"
          :calendar-button="true"
          calendar-button-icon="calendar"
          :enable-time="enableTime"
          :time24hr="time24h"
        />
      </BaseInputGroup>

      <BaseInputGroup
        :label="documentType === 'ESTIMATE' ? $t('estimates.expiry_date') : $t('invoices.due_date')"
        :content-loading="isLoading"
      >
        <BaseDatePicker
          v-model="invoiceStore.newInvoice.due_date"
          :content-loading="isLoading"
          :calendar-button="true"
          calendar-button-icon="calendar"
        />
      </BaseInputGroup>

      <BaseInputGroup
        :label="documentType === 'ESTIMATE' ? $t('estimates.estimate_number') : $t('invoices.invoice_number')"
        :content-loading="isLoading"
        :error="v.invoice_number.$error && v.invoice_number.$errors[0].$message"
        required
      >
        <BaseInput
          v-model="invoiceStore.newInvoice.invoice_number"
          :content-loading="isLoading"
          @input="v.invoice_number.$touch()"
        />
      </BaseInputGroup>

      <BaseInputGroup
        :label="$t('document_form.po_reference')"
        :content-loading="isLoading"
      >
        <BaseInput
          v-model="invoiceStore.newInvoice.po_number"
          :placeholder="$t('document_form.po_reference_placeholder')"
          :content-loading="isLoading"
        />
      </BaseInputGroup>

      <BaseInputGroup
        :label="$t('document_form.document_label')"
        :content-loading="isLoading"
      >
        <BaseInput
          v-model="invoiceStore.newInvoice.document_label"
          :placeholder="documentType === 'ESTIMATE' ? $t('document_form.document_label_estimate_placeholder') : $t('document_form.document_label_invoice_placeholder')"
          :content-loading="isLoading"
        />
      </BaseInputGroup>

      <BaseInputGroup
        :label="$t('document_form.sender_pan_cin')"
        :content-loading="isLoading"
      >
        <BaseInput
          v-model="invoiceStore.newInvoice.sender_pan_cin"
          :placeholder="$t('document_form.sender_pan_cin_placeholder')"
          :content-loading="isLoading"
        />
      </BaseInputGroup>

      <ExchangeRateConverter
        :store="invoiceStore"
        store-prop="newInvoice"
        :v="v"
        :is-loading="isLoading"
        :is-edit="isEdit"
        :customer-currency="invoiceStore.newInvoice.currency_id"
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
        :store="invoiceStore"
        store-prop="newInvoice"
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
          v-model="invoiceStore.newInvoice.payment_method"
          :placeholder="$t('document_form.payment_method_placeholder')"
          :content-loading="isLoading"
        />
      </BaseInputGroup>

      <BaseInputGroup
        :label="$t('document_form.payment_terms')"
        :content-loading="isLoading"
      >
        <BaseInput
          v-model="invoiceStore.newInvoice.payment_terms"
          :placeholder="$t('document_form.payment_terms_placeholder')"
          :content-loading="isLoading"
        />
      </BaseInputGroup>

      <BaseInputGroup
        :label="$t('document_form.regularity')"
        :content-loading="isLoading"
      >
        <BaseInput
          v-model="invoiceStore.newInvoice.regularity"
          :placeholder="$t('document_form.regularity_placeholder')"
          :content-loading="isLoading"
        />
      </BaseInputGroup>

      <BaseInputGroup
        :label="$t('document_form.upi_id')"
        :content-loading="isLoading"
      >
        <BaseInput
          v-model="invoiceStore.newInvoice.upi_id"
          :placeholder="$t('document_form.upi_id_placeholder')"
          :content-loading="isLoading"
        />
      </BaseInputGroup>

      <SectionExtraFields
        :store="invoiceStore"
        store-prop="newInvoice"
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
      <p
        v-if="!invoiceStore.signatories.some((s: { enabled?: boolean }) => s.enabled)"
        class="mb-3 text-xs text-alert-warning-text col-span-full"
      >
        {{ $t('document_form.no_active_signatory_hint') }}
      </p>
      <BaseInputGroup
        :label="$t('document_form.signatory')"
        :content-loading="isLoading"
        :help-text="$t('document_form.signatory_help')"
      >
        <select
          v-model="invoiceStore.newInvoice.signatory_id"
          :aria-label="$t('document_form.signatory')"
          class="w-full rounded-lg border border-line-default bg-surface px-3 py-2 text-sm text-heading focus:outline-none"
          :disabled="isLoading"
          @change="onSignatoryChange"
        >
          <option :value="null">{{ $t('document_form.signatory_default') }}</option>
          <option
            v-for="item in invoiceStore.signatories"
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
          v-model="invoiceStore.newInvoice.signatory_name"
          :placeholder="$t('document_form.signatory_name_override_placeholder')"
          :content-loading="isLoading"
        />
      </BaseInputGroup>

      <BaseInputGroup
        :label="$t('document_form.signatory_designation_override')"
        :content-loading="isLoading"
      >
        <BaseInput
          v-model="invoiceStore.newInvoice.signatory_designation"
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
import { useInvoiceStore } from '../store'
import { useCompanyStore } from '@/scripts/stores/company.store'
import RecurringFields from './RecurringFields.vue'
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
  isRecurring?: boolean
  documentType?: 'INVOICE' | 'ESTIMATE'
  companySettings?: Record<string, string>
}

const props = withDefaults(defineProps<Props>(), {
  isLoading: false,
  isEdit: false,
  isRecurring: false,
  documentType: 'INVOICE',
  companySettings: () => ({}),
})

const invoiceStore = useInvoiceStore()
const companyStore = useCompanyStore()
const customFieldScope = 'newInvoice'
const emptyValidation: ValidationField = { $error: false, $errors: [], $touch: () => {} }

function setWalkInMode(walkIn: boolean): void {
  invoiceStore.newInvoice.is_walk_in = walkIn
  if (walkIn) {
    invoiceStore.newInvoice.customer = null
    invoiceStore.newInvoice.customer_id = null
    if (!invoiceStore.newInvoice.currency_id && companyStore.selectedCompanyCurrency) {
      invoiceStore.newInvoice.currency_id = companyStore.selectedCompanyCurrency.id
      invoiceStore.newInvoice.selectedCurrency = companyStore.selectedCompanyCurrency as unknown as Record<string, unknown>
    }
  } else {
    invoiceStore.newInvoice.customer_name = null
    invoiceStore.newInvoice.customer_email = null
    invoiceStore.newInvoice.customer_phone = null
    invoiceStore.newInvoice.customer_billing_address = null
  }
}

const customFields = useCustomFields({
  store: invoiceStore,
  storeProp: 'newInvoice',
  type: 'Invoice',
  isEdit: () => props.isEdit === true,
})


const enableTime = computed<boolean>(() => {
  return props.companySettings?.invoice_use_time === 'YES'
})

const time24h = computed<boolean>(() => {
  const format = props.companySettings?.carbon_time_format ?? ''
  return format.indexOf('H') > -1
})

const selectedSignatory = computed(() => {
  const id = invoiceStore.newInvoice.signatory_id
  if (id) {
    return invoiceStore.signatories.find((item) => item.id === id) ?? null
  }
  return invoiceStore.signatories.find((item) => item.enabled) ?? null
})

const effectiveShowSignature = computed<boolean>({
  get: () => invoiceStore.newInvoice.show_signature ?? selectedSignatory.value?.show_signature ?? true,
  set: (value: boolean) => { invoiceStore.newInvoice.show_signature = value },
})

const effectiveShowSeal = computed<boolean>({
  get: () => invoiceStore.newInvoice.show_seal ?? selectedSignatory.value?.show_seal ?? false,
  set: (value: boolean) => { invoiceStore.newInvoice.show_seal = value },
})

watch(selectedSignatory, (signatory) => {
  if (!signatory) return
  if (invoiceStore.newInvoice.show_signature === null || invoiceStore.newInvoice.show_signature === undefined) {
    invoiceStore.newInvoice.show_signature = signatory.show_signature
  }
  if (invoiceStore.newInvoice.show_seal === null || invoiceStore.newInvoice.show_seal === undefined) {
    invoiceStore.newInvoice.show_seal = signatory.show_seal
  }
}, { immediate: true })

// Reset the toggles to the chosen signatory's defaults only when the user
// explicitly changes the selector, so loading an existing invoice keeps
// its saved show_signature / show_seal overrides.
function onSignatoryChange(): void {
  if (invoiceStore.newInvoice.signatory_id === '') {
    invoiceStore.newInvoice.signatory_id = null
  }
  const signatory = selectedSignatory.value
  if (!signatory) return
  invoiceStore.newInvoice.show_signature = signatory.show_signature
  invoiceStore.newInvoice.show_seal = signatory.show_seal
}
</script>
