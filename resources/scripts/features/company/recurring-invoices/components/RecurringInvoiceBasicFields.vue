<template>
  <div class="col-span-6 pe-0">
    <BaseCustomerSelectPopup
      :content-loading="isLoading"
      type="recurring-invoice"
    />

    <div class="flex mt-7">
      <div class="relative w-20 mt-8">
        <BaseSwitch
          v-model="recurringInvoiceStore.newRecurringInvoice.send_automatically"
          class="absolute -top-4"
        />
      </div>

      <div class="ms-2">
        <p class="p-0 mb-1 leading-snug text-start text-heading">
          {{ $t('recurring_invoices.send_automatically') }}
        </p>
        <p
          class="p-0 m-0 text-xs leading-tight text-start text-muted"
          style="max-width: 480px"
        >
          {{ $t('recurring_invoices.send_automatically_desc') }}
        </p>
      </div>
    </div>

    <div class="flex mt-5">
      <div class="relative w-20 mt-8">
        <BaseSwitch
          v-model="recurringInvoiceStore.newRecurringInvoice.notify_creator"
          class="absolute -top-4"
        />
      </div>

      <div class="ms-2">
        <p class="p-0 mb-1 leading-snug text-start text-heading">
          {{ $t('recurring_invoices.notify_creator') }}
        </p>
        <p
          class="p-0 m-0 text-xs leading-tight text-start text-muted"
          style="max-width: 480px"
        >
          {{ $t('recurring_invoices.notify_creator_help') }}
        </p>
      </div>
    </div>
  </div>

  <div
    class="grid grid-cols-1 col-span-7 gap-4 mt-8 lg:gap-6 lg:mt-0 lg:grid-cols-2 rounded-xl shadow border border-line-light bg-surface p-5"
  >
    <!-- Starts At -->
    <BaseInputGroup
      :label="$t('recurring_invoices.starts_at')"
      :content-loading="isLoading"
      required
    >
      <BaseDatePicker
        v-model="recurringInvoiceStore.newRecurringInvoice.starts_at"
        :content-loading="isLoading"
        :calendar-button="true"
        calendar-button-icon="calendar"
      />
    </BaseInputGroup>

    <!-- Next Invoice Date -->
    <BaseInputGroup
      :label="$t('recurring_invoices.next_invoice_date')"
      :content-loading="isLoading"
      required
    >
      <BaseDatePicker
        :model-value="nextInvoiceDate"
        :content-loading="isLoading"
        :calendar-button="true"
        :disabled="true"
        calendar-button-icon="calendar"
      />
    </BaseInputGroup>

    <RecurrenceLimitFields
      v-model:limit-by="recurringInvoiceStore.newRecurringInvoice.limit_by"
      v-model:limit-count="recurringInvoiceStore.newRecurringInvoice.limit_count"
      v-model:limit-date="recurringInvoiceStore.newRecurringInvoice.limit_date"
      :content-loading="isLoading"
    />

    <RecurrenceStatusSelect
      v-model="recurringInvoiceStore.newRecurringInvoice.status"
      :include-completed="isCompleted"
      :disabled="isCompleted"
      :content-loading="isLoading"
    />

    <RecurrenceFrequencyField
      v-model="recurringInvoiceStore.newRecurringInvoice.frequency"
      :starts-at="recurringInvoiceStore.newRecurringInvoice.starts_at"
      :content-loading="isLoading"
      @preview="setNextInvoiceDate"
    />

    <div class="col-span-2">
      <BaseInputGroup
        :label="$t('document_form.signatory')"
        :content-loading="isLoading"
        :help-text="$t('document_form.signatory_help')"
      >
        <select
          v-model="recurringInvoiceStore.newRecurringInvoice.signatory_id"
          :aria-label="$t('document_form.signatory')"
          class="w-full rounded-lg border border-line-default bg-surface px-3 py-2 text-sm text-heading focus:outline-none"
          :disabled="isLoading"
          @change="onSignatoryChange"
        >
          <option :value="null">{{ $t('document_form.signatory_default') }}</option>
          <option
            v-for="item in recurringInvoiceStore.signatories"
            :key="item.id"
            :value="item.id"
          >
            {{ item.name }}{{ item.designation ? ' / ' + item.designation : '' }}{{ item.enabled ? '' : ' ' + $t('document_form.inactive_suffix') }}
          </option>
        </select>
      </BaseInputGroup>

      <div class="flex flex-wrap items-center gap-4 mt-2">
        <label class="inline-flex items-center gap-2 rounded-md border border-line-default bg-surface p-2 cursor-pointer">
          <input
            type="checkbox"
            class="h-4 w-4"
            :checked="effectiveShowSignature"
            @change="recurringInvoiceStore.newRecurringInvoice.show_signature = ($event.target as HTMLInputElement).checked"
          >
          <span class="text-sm text-body">{{ $t('document_form.show_signature') }}</span>
        </label>
        <label class="inline-flex items-center gap-2 rounded-md border border-line-default bg-surface p-2 cursor-pointer">
          <input
            type="checkbox"
            class="h-4 w-4"
            :checked="effectiveShowSeal"
            @change="recurringInvoiceStore.newRecurringInvoice.show_seal = ($event.target as HTMLInputElement).checked"
          >
          <span class="text-sm text-body">{{ $t('document_form.show_seal') }}</span>
        </label>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, watch } from 'vue'
import { useRecurringInvoiceStore } from '../store'
import RecurrenceFrequencyField from '@/scripts/components/recurrence/RecurrenceFrequencyField.vue'
import RecurrenceLimitFields from '@/scripts/components/recurrence/RecurrenceLimitFields.vue'
import RecurrenceStatusSelect from '@/scripts/components/recurrence/RecurrenceStatusSelect.vue'
import type { RecurrencePreview } from '@/scripts/api/services/recurrence.service'
import { useCompanyStore } from '@/scripts/stores/company.store'
import { scheduleDateIn } from '@/scripts/utils/format-date'

interface Props {
  isLoading?: boolean
  isEdit?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  isLoading: false,
  isEdit: false,
})

const recurringInvoiceStore = useRecurringInvoiceStore()
const companyStore = useCompanyStore()

/**
 * The stored next run is a moment in UTC; the field shows the day it falls
 * on where the company is, as the schedule's preview does.
 */
const nextInvoiceDate = computed(
  () =>
    scheduleDateIn(
      recurringInvoiceStore.newRecurringInvoice.next_invoice_at,
      companyStore.selectedCompanySettings?.time_zone,
    ) ?? '',
)

/** A completed schedule's status is shown, not chosen; raising its limit restarts it. */
const isCompleted = computed(
  () => recurringInvoiceStore.newRecurringInvoice.status === 'COMPLETED',
)

const selectedSignatory = computed(() => {
  const id = recurringInvoiceStore.newRecurringInvoice.signatory_id
  if (id) {
    return recurringInvoiceStore.signatories.find((item) => item.id === id) ?? null
  }
  return recurringInvoiceStore.signatories.find((item) => item.enabled) ?? null
})

const effectiveShowSignature = computed<boolean>({
  get: () => recurringInvoiceStore.newRecurringInvoice.show_signature ?? selectedSignatory.value?.show_signature ?? true,
  set: (value: boolean) => { recurringInvoiceStore.newRecurringInvoice.show_signature = value },
})

const effectiveShowSeal = computed<boolean>({
  get: () => recurringInvoiceStore.newRecurringInvoice.show_seal ?? selectedSignatory.value?.show_seal ?? false,
  set: (value: boolean) => { recurringInvoiceStore.newRecurringInvoice.show_seal = value },
})

watch(selectedSignatory, (signatory) => {
  if (!signatory) return
  if (recurringInvoiceStore.newRecurringInvoice.show_signature === null || recurringInvoiceStore.newRecurringInvoice.show_signature === undefined) {
    recurringInvoiceStore.newRecurringInvoice.show_signature = signatory.show_signature
  }
  if (recurringInvoiceStore.newRecurringInvoice.show_seal === null || recurringInvoiceStore.newRecurringInvoice.show_seal === undefined) {
    recurringInvoiceStore.newRecurringInvoice.show_seal = signatory.show_seal
  }
}, { immediate: true })

function onSignatoryChange(): void {
  if (recurringInvoiceStore.newRecurringInvoice.signatory_id === '') {
    recurringInvoiceStore.newRecurringInvoice.signatory_id = null
  }
  const signatory = selectedSignatory.value
  if (!signatory) return
  recurringInvoiceStore.newRecurringInvoice.show_signature = signatory.show_signature
  recurringInvoiceStore.newRecurringInvoice.show_seal = signatory.show_seal
}

/**
 * The schedule as it was loaded. An edited schedule keeps its stored next
 * invoice date until its frequency or start date changes.
 */
let loaded: { frequency: string | null; starts_at: string } | null = null

// Taken when the saved record arrives, which can be after the loading flag
// settles; a new schedule has no id and never keeps a stored date.
watch(
  () => recurringInvoiceStore.newRecurringInvoice.id,
  (id) => {
    if (id && props.isEdit) {
      const { frequency, starts_at } = recurringInvoiceStore.newRecurringInvoice
      loaded = { frequency, starts_at: String(starts_at ?? '').slice(0, 10) }
    }
  },
  { immediate: true },
)

function setNextInvoiceDate(preview: RecurrencePreview | null): void {
  const current = recurringInvoiceStore.newRecurringInvoice
  const matched = recurringInvoiceStore.frequencies.find((f) => f.value === current.frequency)
  if (matched || current.frequency) {
    current.regularity = matched?.label ?? current.frequency
  }
  const unchanged =
    loaded !== null &&
    loaded.frequency === current.frequency &&
    loaded.starts_at === String(current.starts_at ?? '').slice(0, 10)

  if (preview && !unchanged) {
    current.next_invoice_at = preview.next_invoice_at
  }
}
</script>
