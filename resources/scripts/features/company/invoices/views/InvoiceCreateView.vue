<template>
  <BasePage class="relative invoice-create-page">
    <form @submit.prevent="submitForm">
      <BasePageHeader :help="$t(isRecurring ? 'page_help.recurring_invoices' : 'page_help.invoices')" :title="pageTitle">
        <BaseBreadcrumb>
          <BaseBreadcrumbItem :title="$t('general.home')" to="/admin/dashboard" />
          <BaseBreadcrumbItem
            :title="documentType === 'ESTIMATE' ? $t('estimates.estimate', 2) : $t('invoices.invoice', 2)"
            :to="documentType === 'ESTIMATE' ? '/admin/estimates' : '/admin/invoices'"
          />
          <BaseBreadcrumbItem
            v-if="isEdit"
            :title="documentType === 'ESTIMATE' ? $t('estimates.edit_estimate') : $t('invoices.edit_invoice')"
            to="#"
            active
          />
          <BaseBreadcrumbItem
            v-else
            :title="documentType === 'ESTIMATE' ? $t('estimates.new_estimate') : $t('invoices.new_invoice')"
            to="#"
            active
          />
        </BaseBreadcrumb>

        <!-- Document type choice: Invoice or Estimate -->
        <div class="flex flex-wrap items-center gap-3 mt-3 mb-1">
          <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-md border border-line-light cursor-pointer transition">
            <input
              v-model="documentType"
              type="radio"
              value="INVOICE"
              class="h-4 w-4"
            >
            <span class="text-sm font-medium text-heading">{{ $t('general.invoice') }}</span>
          </label>
          <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-md border border-line-light cursor-pointer transition">
            <input
              v-model="documentType"
              type="radio"
              value="ESTIMATE"
              class="h-4 w-4"
            >
            <span class="text-sm font-medium text-heading">{{ $t('general.estimate') }}</span>
          </label>
        </div>

        <!-- Phones get these in the bottom bar and the form instead -->
        <template v-if="!isPhone" #actions>
          <!-- Make Recurring Toggle -->
          <div v-if="!isEdit" class="flex items-center me-4">
            <BaseSwitch v-model="isRecurring" class="me-2" aria-labelledby="make-recurring-label" />
            <span id="make-recurring-label" class="text-sm font-medium text-heading whitespace-nowrap">{{ $t('recurring_invoices.make_recurring') }}</span>
          </div>

          <ExtensionSlot name="entity" entity="invoice" area="actions:form" :context="extensionFormContext" />

          <router-link
            v-if="isEdit"
            :to="`/invoices/pdf/${invoiceStore.newInvoice.unique_hash}`"
            target="_blank"
            class="inline-flex rounded-lg me-3"
          >
            <BaseButton tag="span" variant="primary-outline">
              <span class="flex">
                {{ $t('general.view_pdf') }}
              </span>
            </BaseButton>
          </router-link>

          <BaseButton
            :loading="isSaving"
            :disabled="isSaving"
            variant="primary"
            type="submit"
          >
            <template #left="slotProps">
              <BaseIcon
                v-if="!isSaving"
                name="ArrowDownOnSquareIcon"
                :class="slotProps.class"
              />
            </template>
            {{ saveLabel }}
          </BaseButton>
        </template>
      </BasePageHeader>

      <DocumentFormActionBar
        :total="invoiceStore.getTotal"
        :currency="invoiceStore.newInvoice.selectedCurrency"
        :save-label="saveLabel"
        :saving="isSaving"
        :loading="isLoadingContent"
        :pdf-url="isEdit ? `/invoices/pdf/${invoiceStore.newInvoice.unique_hash}` : null"
      />

      <!-- On phones, making it recurring is a setting of the document -->
      <label
        v-if="isPhone && !isEdit"
        class="flex items-center justify-between gap-4 px-4 py-3 mt-5 border cursor-pointer glass rounded-xl"
      >
        <span id="make-recurring-sheet-label" class="text-sm font-medium text-heading">
          {{ $t('recurring_invoices.make_recurring') }}
        </span>
        <BaseSwitch v-model="isRecurring" aria-labelledby="make-recurring-sheet-label" />
      </label>

      <!-- Phones have no header actions, so module form actions get a row of their own, only when there are any -->
      <div v-if="isPhone && formActions.length" class="flex flex-wrap items-center gap-2 px-4 py-3 mt-3 border glass rounded-xl">
        <ExtensionSlot name="entity" entity="invoice" area="actions:form" :context="extensionFormContext" />
      </div>

      <!-- Select Customer & Basic Fields -->
      <InvoiceBasicFields
        :v="v$"
        :is-loading="isLoadingContent"
        :is-edit="isEdit"
        :is-recurring="isRecurring"
        :document-type="documentType"
      />

      <BaseScrollPane>
        <!-- Invoice Items -->
        <DocumentItemsTable
          :currency="invoiceStore.newInvoice.selectedCurrency"
          :is-loading="isLoadingContent"
          :item-validation-scope="invoiceValidationScope"
          :tax-included-setting="companyStore.selectedCompanySettings.tax_included"
          :store="invoiceStore"
          store-prop="newInvoice"
        />

        <ExtensionSlot name="entity" entity="invoice" area="formSections" :context="extensionFormContext" />

        <!-- Invoice Footer Section -->
        <div
          class="grid grid-cols-1 gap-6 mt-8 invoice-foot lg:grid-cols-12 lg:gap-7 lg:items-start"
        >
          <div class="relative w-full lg:col-span-7 flex flex-col gap-6">
            <!-- Section: Terms & Conditions / Footer -->
            <div class="p-4 border glass rounded-xl md:p-6">
              <div class="pb-2.5 mb-4 border-b border-line-light text-xs font-semibold uppercase tracking-wide text-muted">
                Terms &amp; Conditions / Footer
              </div>

              <!-- Invoice Custom Notes -->
              <DocumentNotes
                :store="invoiceStore"
                store-prop="newInvoice"
                :fields="invoiceNoteFieldList"
                type="Invoice"
              />

              <!-- Invoice Payment Link: a recurring invoice's copies use the company default -->
              <BaseInputGroup
                v-if="!isRecurring"
                :label="$t('invoices.payment_link')"
                :help-text="$t('invoices.payment_link_help')"
                :content-loading="isLoadingContent"
                :error="v$.payment_link?.$error && v$.payment_link.$errors[0].$message"
                class="mt-4"
              >
                <BaseInput
                  v-model="invoiceStore.newInvoice.payment_link"
                  type="url"
                  placeholder="https://"
                  :content-loading="isLoadingContent"
                  :invalid="v$.payment_link?.$error"
                  @input="v$.payment_link?.$touch()"
                />
              </BaseInputGroup>

              <div class="grid grid-cols-1 gap-4 mt-4 md:grid-cols-2">
                <BaseInputGroup
                  label="Validity / Payment Note (Optional)"
                  :content-loading="isLoadingContent"
                >
                  <BaseInput
                    v-model="invoiceStore.newInvoice.validity_note"
                    placeholder="e.g. Valid for 30 days"
                    :content-loading="isLoadingContent"
                  />
                </BaseInputGroup>

                <BaseInputGroup
                  label="Footer Registration / GSTIN (Optional)"
                  :content-loading="isLoadingContent"
                >
                  <BaseInput
                    v-model="invoiceStore.newInvoice.footer_registration"
                    placeholder="e.g. Reg. No. / GSTIN"
                    :content-loading="isLoadingContent"
                  />
                </BaseInputGroup>
              </div>

              <SectionExtraFields
                :store="invoiceStore"
                store-prop="newInvoice"
                section="terms_footer"
                :is-loading="isLoadingContent"
              />
            </div>

            <!-- Invoice Template Button -->
            <div>
              <TemplateSelectButton
                :store="invoiceStore"
                store-prop="newInvoice"
                :is-mark-as-default="isMarkAsDefault"
              />
              <SelectTemplateModal />
            </div>
          </div>

          <div class="w-full lg:col-span-5 lg:flex lg:justify-end">
            <DocumentTotals
              :currency="invoiceStore.newInvoice.selectedCurrency"
              :is-loading="isLoadingContent"
              :store="invoiceStore"
              store-prop="newInvoice"
              tax-popup-type="invoice"
            />
          </div>
        </div>
      </BaseScrollPane>
    </form>
  </BasePage>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import cloneDeep from 'lodash/cloneDeep'
import { parseISO, isValid, addDays, format, differenceInCalendarDays } from 'date-fns'
import {
  required,
  maxLength,
  helpers,
  requiredIf,
  decimal,
  email,
} from '@vuelidate/validators'
import useVuelidate from '@vuelidate/core'
import { useInvoiceStore } from '../store'
import { useRecurringInvoiceStore } from '@/scripts/features/company/recurring-invoices/store'
import { useCompanyStore } from '@/scripts/stores/company.store'
import { useNotificationStore } from '@/scripts/stores/notification.store'
import { useBreakpoints } from '@/scripts/composables/use-breakpoints'
import {
  handleApiError,
  getErrorTranslationKey,
} from '@/scripts/utils/error-handling'
import ExtensionSlot from '@/scripts/extensions/ExtensionSlot.vue'
import { useEntityContributions } from '@/scripts/extensions/runtime'
import { currencyCodeOf, entityFormContext } from '@/scripts/extensions/records'
import { useEntitySaveHooks } from '@/scripts/composables/use-entity-save-hooks'
import InvoiceBasicFields from '../components/InvoiceBasicFields.vue'
import {
  DocumentItemsTable,
  DocumentFormActionBar,
  DocumentTotals,
  DocumentNotes,
  TemplateSelectButton,
  SelectTemplateModal,
  SectionExtraFields,
} from '../../../shared/document-form'

const invoiceStore = useInvoiceStore()
const recurringInvoiceStore = useRecurringInvoiceStore()
const companyStore = useCompanyStore()
const notificationStore = useNotificationStore()
const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const { isPhone } = useBreakpoints()

const invoiceValidationScope = 'newInvoice'
const isSaving = ref<boolean>(false)
const isMarkAsDefault = ref<boolean>(false)
const isRecurring = ref<boolean>(false)

/** Document type: Invoice or Estimate. Defaults to Invoice for backward
 * compatibility; switching to Estimate routes the save through the estimate
 * store instead of the invoice store, so the record lands on the estimates
 * table with the right label and routes.
 */
const documentType = ref<'INVOICE' | 'ESTIMATE'>('INVOICE')

// Auto-due-date bookkeeping: tracks whether the user has manually edited the
// due date, so the invoice_date watcher can avoid clobbering a manual value.
const dueDateManuallyChanged = ref<boolean>(false)
let isAutoUpdatingDueDate = false
const expectedAutoDueDate = ref<string | null>(null)

const invoiceNoteFieldList = ref<string[]>(['customer', 'company', 'invoice'])

const isLoadingContent = computed<boolean>(
  () => invoiceStore.isFetchingInvoice || invoiceStore.isFetchingInitialSettings,
)

const pageTitle = computed<string>(() => {
  if (isRecurringEdit.value) return t('recurring_invoices.edit_invoice')
  if (isEdit.value) return t('invoices.edit_invoice')
  return documentType.value === 'ESTIMATE' ? t('estimates.new_estimate') : t('invoices.new_invoice')
})

const isEdit = computed<boolean>(() =>
  route.name === 'invoices.edit' || route.name === 'recurring-invoices.edit',
)

const isRecurringEdit = computed<boolean>(() =>
  route.name === 'recurring-invoices.edit',
)

/** Module form actions, sections and save hooks; see registerEntityFormSection / registerEntitySaveHook. */
const extensionFormContext = entityFormContext('invoice', {
  isEdit: () => isEdit.value,
  record: () => invoiceStore.newInvoice,
  isRecurring: () => isRecurring.value,
  total: () => invoiceStore.getTotal,
  currencyCode: () => currencyCodeOf(invoiceStore.newInvoice.selectedCurrency),
  date: () => invoiceStore.newInvoice.invoice_date || null,
  dueDate: () => invoiceStore.newInvoice.due_date || null,
})
const formActions = useEntityContributions('actions:form', 'invoice')
const saveHooks = useEntitySaveHooks()

const EXTENDED_SYNC_KEYS = [
  'is_walk_in',
  'customer_name',
  'customer_email',
  'customer_phone',
  'customer_billing_address',
  'customer_tax_id',
  'payment_method',
  'payment_terms',
  'regularity',
  'sender_pan_cin',
  'document_label',
  'po_number',
  'reference_number',
  'upi_id',
  'amount_in_words',
  'signatory_id',
  'show_signature',
  'show_seal',
  'signatory_name',
  'signatory_designation',
  'validity_note',
  'footer_registration',
  'section_extra_fields',
] as const

function syncExtendedFields(
  source: Record<string, unknown>,
  target: Record<string, unknown>,
): void {
  for (const key of EXTENDED_SYNC_KEYS) {
    if (key in source) {
      target[key] = key === 'section_extra_fields' && source[key] !== null && typeof source[key] === 'object'
        ? cloneDeep(source[key])
        : source[key]
    }
  }
}

const customerSelectionRequired = () =>
  !invoiceStore.newInvoice.is_walk_in && !String(invoiceStore.newInvoice.customer_name ?? '').trim()

const walkInNameRequired = () =>
  Boolean(invoiceStore.newInvoice.is_walk_in) || !invoiceStore.newInvoice.customer_id

const saveLabel = computed<string>(() => {
  if (isRecurring.value) return t('recurring_invoices.save_invoice')
  return documentType.value === 'ESTIMATE' ? t('estimates.save_estimate') : t('invoices.save_invoice')
})

const rules = computed(() => {
  const customerRules: Record<string, unknown> = {
    customer_email: {
      email: helpers.withMessage(t('validation.email'), email),
    },
  }

  const needsCustomerSelection =
    !invoiceStore.newInvoice.is_walk_in && !String(invoiceStore.newInvoice.customer_name ?? '').trim()

  if (needsCustomerSelection) {
    customerRules.customer_id = {
      required: helpers.withMessage(t('validation.required'), required),
    }
  } else {
    customerRules.customer_name = {
      required: helpers.withMessage(t('validation.required'), required),
    }
  }

  if (isRecurring.value) {
    return customerRules
  }

  return {
    ...customerRules,
    invoice_date: {
      required: helpers.withMessage(t('validation.required'), required),
    },
    reference_number: {
      maxLength: helpers.withMessage(t('validation.price_maxlength'), maxLength(255)),
    },
    invoice_number: {
      required: helpers.withMessage(t('validation.required'), required),
    },
    exchange_rate: {
      required: requiredIf(() => invoiceStore.showExchangeRate),
    },
    payment_link: {
      webAddress: helpers.withMessage(
        t('settings.customization.invoices.payment_link_invalid'),
        (value: string | null) => !value || /^https?:\/\/\S+$/i.test(value.trim()),
      ),
    },
  }
})

const v$ = useVuelidate(
  rules,
  computed(() => invoiceStore.newInvoice),
  { $scope: invoiceValidationScope },
)

// Initialization
invoiceStore.resetCurrentInvoice()
v$.value.$reset()

watch(
  () => invoiceStore.newInvoice.is_walk_in,
  () => {
    v$.value.$reset()
  },
)

// Check for recurring mode
if (route.query.recurring === '1' || isRecurringEdit.value) {
  isRecurring.value = true
}

// Initialize recurring store
recurringInvoiceStore.initFrequencies(t)

if (isRecurringEdit.value) {
  // Editing a recurring invoice — load its data into both stores
  recurringInvoiceStore.resetCurrentRecurringInvoice()
  invoiceStore.fetchInvoiceSignatories()
  recurringInvoiceStore.fetchRecurringInvoiceInitialSettings(
    true,
    { id: route.params.id as string, query: route.query as unknown as Record<string, string> },
  ).then(() => {
    // Sync recurring data to invoice store for the shared form fields
    const ri = recurringInvoiceStore.newRecurringInvoice
    invoiceStore.newInvoice.customer = ri.customer
    invoiceStore.newInvoice.customer_id = ri.customer_id
    invoiceStore.newInvoice.items = ri.items as typeof invoiceStore.newInvoice.items
    invoiceStore.newInvoice.taxes = ri.taxes as typeof invoiceStore.newInvoice.taxes
    invoiceStore.newInvoice.notes = ri.notes
    invoiceStore.newInvoice.discount = ri.discount
    invoiceStore.newInvoice.discount_type = ri.discount_type as typeof invoiceStore.newInvoice.discount_type
    invoiceStore.newInvoice.discount_val = ri.discount_val
    invoiceStore.newInvoice.discount_per_item = ri.discount_per_item
    invoiceStore.newInvoice.tax_per_item = ri.tax_per_item
    invoiceStore.newInvoice.tax_included = ri.tax_included
    invoiceStore.newInvoice.template_name = ri.template_name
    invoiceStore.newInvoice.currency_id = ri.currency_id as typeof invoiceStore.newInvoice.currency_id
    invoiceStore.newInvoice.exchange_rate = ri.exchange_rate as typeof invoiceStore.newInvoice.exchange_rate
    invoiceStore.newInvoice.customFields = ri.customFields as typeof invoiceStore.newInvoice.customFields
    syncExtendedFields(
      ri as unknown as Record<string, unknown>,
      invoiceStore.newInvoice as unknown as Record<string, unknown>,
    )
    if (!invoiceStore.newInvoice.regularity && ri.frequency) {
      invoiceStore.newInvoice.regularity = ri.selectedFrequency?.label ?? ri.frequency
    }
  })
} else if (!isRecurring.value) {
  // Normal invoice create/edit
  invoiceStore.fetchInvoiceInitialSettings(
    isEdit.value,
    { id: route.params.id as string, query: route.query as unknown as Record<string, string> },
  )
} else {
  // New recurring invoice — just initialize
  recurringInvoiceStore.resetCurrentRecurringInvoice()
  invoiceStore.fetchInvoiceInitialSettings(
    false,
    { query: route.query as unknown as Record<string, string> },
  )
}

// Preserve shared fields (payment, regularity, signatory, walk-in, and extras)
// when switching between Invoice, Estimate, and Recurring modes.
watch(isRecurring, (newVal) => {
  if (newVal && !isRecurringEdit.value) {
    recurringInvoiceStore.resetCurrentRecurringInvoice()
    syncExtendedFields(
      invoiceStore.newInvoice as unknown as Record<string, unknown>,
      recurringInvoiceStore.newRecurringInvoice as unknown as Record<string, unknown>,
    )
  } else if (!newVal && !isRecurringEdit.value) {
    syncExtendedFields(
      recurringInvoiceStore.newRecurringInvoice as unknown as Record<string, unknown>,
      invoiceStore.newInvoice as unknown as Record<string, unknown>,
    )
  }
})

watch(
  () => recurringInvoiceStore.newRecurringInvoice.frequency,
  (freq) => {
    if (!isRecurring.value || !freq) return
    const matched = recurringInvoiceStore.frequencies.find((f) => f.value === freq)
    invoiceStore.newInvoice.regularity = matched?.label ?? freq
  },
)

let cachedInvoiceNumber = ''
let cachedEstimateNumber = ''

watch(documentType, async (newType, oldType) => {
  const { useEstimateStore } = await import('../../estimates/store')
  const estimateStore = useEstimateStore()

  if (newType === 'ESTIMATE') {
    if (!isEdit.value && oldType === 'INVOICE') {
      cachedInvoiceNumber = invoiceStore.newInvoice.invoice_number
      if (!cachedEstimateNumber) {
        try {
          const res = await estimateStore.getNextNumber()
          cachedEstimateNumber = res?.data?.nextNumber ?? ''
        } catch {
          // keep current number if fetch fails
        }
      }
      if (cachedEstimateNumber) {
        invoiceStore.newInvoice.invoice_number = cachedEstimateNumber
      }
    }
    syncExtendedFields(
      invoiceStore.newInvoice as unknown as Record<string, unknown>,
      estimateStore.newEstimate as unknown as Record<string, unknown>,
    )
  } else if (newType === 'INVOICE' && !isEdit.value && oldType === 'ESTIMATE') {
    cachedEstimateNumber = invoiceStore.newInvoice.invoice_number
    if (cachedInvoiceNumber) {
      invoiceStore.newInvoice.invoice_number = cachedInvoiceNumber
    }
  }
})

watch(
  () => invoiceStore.newInvoice.customer,
  (newVal) => {
    if (newVal && (newVal as unknown as Record<string, unknown>).currency) {
      invoiceStore.newInvoice.selectedCurrency = (
        newVal as unknown as Record<string, unknown>
      ).currency as unknown as Record<string, unknown>
    }
  },
)

// Detect manual edits to the due date so we know not to overwrite them
// when the invoice date changes afterwards.
watch(
  () => invoiceStore.newInvoice.due_date,
  (newDueDate, oldDueDate) => {
    if (
      !isAutoUpdatingDueDate
      && newDueDate !== oldDueDate
      && oldDueDate !== undefined
      && newDueDate !== expectedAutoDueDate.value
    ) {
      dueDateManuallyChanged.value = true
    }
  },
)

// Auto-compute due_date = invoice_date + invoice_due_date_days whenever the
// invoice date changes, if the company setting opts into automatic dates
// and the user hasn't locked a manual due date in the future.
watch(
  () => invoiceStore.newInvoice.invoice_date,
  (newInvoiceDate, oldInvoiceDate) => {
    if (
      companyStore.selectedCompanySettings?.invoice_set_due_date_automatically !== 'YES'
      || !newInvoiceDate
      || newInvoiceDate === oldInvoiceDate
      || oldInvoiceDate === undefined
    ) {
      return
    }

    const dueDateDays = parseInt(
      companyStore.selectedCompanySettings?.invoice_due_date_days ?? '0',
      10,
    )
    const invoiceDate = parseISO(newInvoiceDate as string)
    if (!isValid(invoiceDate)) {
      return
    }

    const calculatedDueDate = format(addDays(invoiceDate, dueDateDays), 'yyyy-MM-dd')
    expectedAutoDueDate.value = calculatedDueDate

    if (dueDateManuallyChanged.value) {
      const currentDueDate = invoiceStore.newInvoice.due_date
      if (currentDueDate) {
        const currentDue = parseISO(currentDueDate as string)
        if (isValid(currentDue) && differenceInCalendarDays(currentDue, invoiceDate) >= 0) {
          // Manual due date still valid — leave it alone
          return
        }
      }
      // Manual due date is in the past / invalid — take back control
      dueDateManuallyChanged.value = false
    }

    isAutoUpdatingDueDate = true
    invoiceStore.newInvoice.due_date = calculatedDueDate
    isAutoUpdatingDueDate = false
  },
)

async function submitForm(): Promise<void> {
  v$.value.$touch()

  if (v$.value.$invalid) {
    // The first invalid field, often the customer, takes focus on its own
    notificationStore.showNotification({ type: 'error', message: t('general.check_highlighted_fields') })
    return
  }

  isSaving.value = true

  try {
    if (isRecurring.value) {
      const recurringData = recurringInvoiceStore.newRecurringInvoice
      const invoiceData = invoiceStore.newInvoice

      // Build clean payload with only backend-expected fields
      const data: Record<string, unknown> = {
        // Recurring-specific fields
        starts_at: recurringData.starts_at,
        send_automatically: recurringData.send_automatically ? 1 : 0,
        frequency: recurringData.frequency,
        status: recurringData.status || 'ACTIVE',
        limit_by: recurringData.limit_by || 'NONE',
        limit_count: recurringData.limit_count,
        limit_date: recurringData.limit_date,

        // Shared fields from invoice form
        customer_id: invoiceData.customer_id,
        is_walk_in: invoiceData.is_walk_in,
        customer_name: invoiceData.customer_name,
        customer_email: invoiceData.customer_email,
        customer_phone: invoiceData.customer_phone,
        customer_billing_address: invoiceData.customer_billing_address,
        customer_tax_id: invoiceData.customer_tax_id,
        payment_method: invoiceData.payment_method,
        payment_terms: invoiceData.payment_terms,
        regularity: invoiceData.regularity || recurringData.selectedFrequency?.label || recurringData.frequency,
        sender_pan_cin: invoiceData.sender_pan_cin,
        document_label: invoiceData.document_label,
        po_number: invoiceData.po_number,
        reference_number: invoiceData.reference_number,
        upi_id: invoiceData.upi_id,
        amount_in_words: invoiceData.amount_in_words,
        signatory_id: invoiceData.signatory_id,
        show_signature: invoiceData.show_signature,
        show_seal: invoiceData.show_seal,
        signatory_name: invoiceData.signatory_name,
        signatory_designation: invoiceData.signatory_designation,
        validity_note: invoiceData.validity_note,
        footer_registration: invoiceData.footer_registration,
        section_extra_fields: cloneDeep(invoiceData.section_extra_fields),
        discount: invoiceData.discount,
        discount_type: invoiceData.discount_type,
        discount_val: invoiceData.discount_val,
        discount_per_item: invoiceData.discount_per_item,
        tax_per_item: invoiceData.tax_per_item,
        tax_included: invoiceData.tax_included,
        sales_tax_type: invoiceData.sales_tax_type,
        sales_tax_address_type: invoiceData.sales_tax_address_type,
        notes: invoiceData.notes,
        template_name: invoiceData.template_name,
        items: cloneDeep(invoiceData.items),
        taxes: cloneDeep(invoiceData.taxes),
        currency_id: invoiceData.currency_id,
        exchange_rate: invoiceData.exchange_rate,
        customFields: invoiceData.customFields,

        // Calculated totals
        sub_total: Math.round(invoiceStore.getSubTotal),
        total: Math.round(invoiceStore.getTotal),
        tax: Math.round(invoiceStore.getTotalTax),
      }

      let response
      if (isRecurringEdit.value) {
        data.id = recurringData.id
        response = await recurringInvoiceStore.updateRecurringInvoice(data)
      } else {
        response = await recurringInvoiceStore.addRecurringInvoice(data)
      }
      router.push(`/admin/recurring-invoices/${response.data.data.id}/view`)
    } else if (documentType.value === 'ESTIMATE') {
      // Route to estimate store when document type is Estimate
      const { useEstimateStore } = await import('../../estimates/store')
      const estimateStore = useEstimateStore()

      // Sync invoice form data to estimate store
      estimateStore.newEstimate.customer = invoiceStore.newInvoice.customer
      estimateStore.newEstimate.customer_id = invoiceStore.newInvoice.customer_id
      estimateStore.newEstimate.items = invoiceStore.newInvoice.items
      estimateStore.newEstimate.taxes = invoiceStore.newInvoice.taxes
      estimateStore.newEstimate.notes = invoiceStore.newInvoice.notes
      estimateStore.newEstimate.discount = invoiceStore.newInvoice.discount
      estimateStore.newEstimate.discount_type = invoiceStore.newInvoice.discount_type
      estimateStore.newEstimate.discount_val = invoiceStore.newInvoice.discount_val
      estimateStore.newEstimate.discount_per_item = invoiceStore.newInvoice.discount_per_item
      estimateStore.newEstimate.tax_per_item = invoiceStore.newInvoice.tax_per_item
      estimateStore.newEstimate.tax_included = invoiceStore.newInvoice.tax_included
      estimateStore.newEstimate.template_name = invoiceStore.newInvoice.template_name
      estimateStore.newEstimate.currency_id = invoiceStore.newInvoice.currency_id
      estimateStore.newEstimate.exchange_rate = invoiceStore.newInvoice.exchange_rate
      estimateStore.newEstimate.customFields = invoiceStore.newInvoice.customFields
      estimateStore.newEstimate.selectedCurrency = invoiceStore.newInvoice.selectedCurrency
      estimateStore.newEstimate.estimate_date = invoiceStore.newInvoice.invoice_date
      estimateStore.newEstimate.expiry_date = invoiceStore.newInvoice.due_date
      estimateStore.newEstimate.estimate_number = invoiceStore.newInvoice.invoice_number
      syncExtendedFields(
        invoiceStore.newInvoice as unknown as Record<string, unknown>,
        estimateStore.newEstimate as unknown as Record<string, unknown>,
      )
      if (!estimateStore.newEstimate.template_name?.startsWith('estimate')) {
        estimateStore.newEstimate.template_name = 'estimate1'
      }

      const data: Record<string, unknown> = {
        ...cloneDeep(estimateStore.newEstimate),
        sub_total: Math.round(estimateStore.getSubTotal),
        total: Math.round(estimateStore.getTotal),
        tax: Math.round(estimateStore.getTotalTax),
      }

      const items = data.items as Array<Record<string, unknown>>
      if (data.discount_per_item === 'YES') {
        items.forEach((item, index) => {
          if (item.discount_type === 'fixed') {
            items[index].discount = Math.round((item.discount as number) * 100)
          }
        })
      } else {
        if (data.discount_type === 'fixed') {
          data.discount = Math.round((data.discount as number) * 100)
        }
      }

      const taxes = data.taxes as Array<Record<string, unknown>>
      if (data.tax_per_item !== 'YES' && taxes.length) {
        data.tax_type_ids = taxes.map((tax) => tax.tax_type_id)
      }

      const action = isEdit.value
        ? estimateStore.updateEstimate
        : estimateStore.addEstimate

      const res = await action(data)
      if (res.data.data) {
        // The estimate is saved; module hooks cannot fail the save.
        const handled = await saveHooks.run('estimate', res.data.data, extensionFormContext)
        if (!handled) {
          router.push(`/admin/estimates/${res.data.data.id}/view`)
        }
      }
    } else {
      const data: Record<string, unknown> = {
        ...cloneDeep(invoiceStore.newInvoice),
        sub_total: Math.round(invoiceStore.getSubTotal),
        total: Math.round(invoiceStore.getTotal),
        tax: Math.round(invoiceStore.getTotalTax),
      }

      const items = data.items as Array<Record<string, unknown>>
      if (data.discount_per_item === 'YES') {
        items.forEach((item, index) => {
          if (item.discount_type === 'fixed') {
            items[index].discount = (item.discount as number) * 100
          }
        })
      } else {
        if (data.discount_type === 'fixed') {
          data.discount = (data.discount as number) * 100
        }
      }

      const taxes = data.taxes as Array<Record<string, unknown>>
      if (data.tax_per_item !== 'YES' && taxes.length) {
        data.tax_type_ids = taxes.map((tax) => tax.tax_type_id)
      }

      const action = isEdit.value
        ? invoiceStore.updateInvoice
        : invoiceStore.addInvoice

      const response = await action(data)
      // The invoice is saved; module hooks cannot fail the save (see useEntitySaveHooks).
      const handled = await saveHooks.run('invoice', response.data.data, extensionFormContext)

      if (!handled) {
        router.push(`/admin/invoices/${response.data.data.id}/view`)
      }
    }
  } catch (err: unknown) {
    const normalized = handleApiError(err)
    const translationKey = getErrorTranslationKey(normalized.message)

    notificationStore.showNotification({
      type: 'error',
      message: translationKey ? t(translationKey) : normalized.message,
    })
  } finally {
    isSaving.value = false
  }
}
</script>
