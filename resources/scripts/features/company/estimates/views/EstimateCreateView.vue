<template>
  <BasePage class="relative estimate-create-page">
    <form @submit.prevent="submitForm">
      <BasePageHeader :help="$t('page_help.estimates')" :title="pageTitle">
        <BaseBreadcrumb>
          <BaseBreadcrumbItem :title="$t('general.home')" to="/admin/dashboard" />
          <BaseBreadcrumbItem
            :title="$t('estimates.estimate', 2)"
            to="/admin/estimates"
          />
          <BaseBreadcrumbItem
            v-if="isEdit"
            :title="$t('estimates.edit_estimate')"
            to="#"
            active
          />
          <BaseBreadcrumbItem v-else :title="$t('estimates.new_estimate')" to="#" active />
        </BaseBreadcrumb>

        <!-- Phones get these in the bottom bar instead -->
        <template v-if="!isPhone" #actions>
          <ExtensionSlot name="entity" entity="estimate" area="actions:form" :context="extensionFormContext" />

          <router-link
            v-if="isEdit"
            :to="`/estimates/pdf/${estimateStore.newEstimate.unique_hash}`"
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
            :content-loading="isLoadingContent"
            variant="primary"
            type="submit"
          >
            <template #left="slotProps">
              <BaseIcon
                v-if="!isSaving"
                :class="slotProps.class"
                name="ArrowDownOnSquareIcon"
              />
            </template>
            {{ $t('estimates.save_estimate') }}
          </BaseButton>
        </template>
      </BasePageHeader>

      <DocumentFormActionBar
        :total="estimateStore.getTotal"
        :currency="estimateStore.newEstimate.selectedCurrency"
        :save-label="$t('estimates.save_estimate')"
        :saving="isSaving"
        :loading="isLoadingContent"
        :pdf-url="isEdit ? `/estimates/pdf/${estimateStore.newEstimate.unique_hash}` : null"
      />

      <!-- Phones have no header actions, so module form actions get a row of their own, only when there are any -->
      <div v-if="isPhone && formActions.length" class="flex flex-wrap items-center gap-2 px-4 py-3 mt-3 border glass rounded-xl">
        <ExtensionSlot name="entity" entity="estimate" area="actions:form" :context="extensionFormContext" />
      </div>

      <!-- Select Customer & Basic Fields -->
      <EstimateBasicFields
        :v="v$"
        :is-loading="isLoadingContent"
        :is-edit="isEdit"
      />

      <BaseScrollPane>
        <!-- Estimate Items -->
        <DocumentItemsTable
          :currency="estimateStore.newEstimate.selectedCurrency"
          :is-loading="isLoadingContent"
          :item-validation-scope="estimateValidationScope"
          :tax-included-setting="companyStore.selectedCompanySettings.tax_included"
          :store="estimateStore"
          store-prop="newEstimate"
        />

        <ExtensionSlot name="entity" entity="estimate" area="formSections" :context="extensionFormContext" />

        <!-- Estimate Footer Section -->
        <div
          class="grid grid-cols-1 gap-6 mt-8 estimate-foot lg:grid-cols-12 lg:gap-7 lg:items-start"
        >
          <div class="relative w-full lg:col-span-7 flex flex-col gap-6">
            <!-- Section: Terms & Conditions / Footer -->
            <div class="p-4 border glass rounded-xl md:p-6">
              <div class="pb-2.5 mb-4 border-b border-line-light text-xs font-semibold uppercase tracking-wide text-muted">
                Terms &amp; Conditions / Footer
              </div>

              <!-- Estimate Custom Notes -->
              <DocumentNotes
                :store="estimateStore"
                store-prop="newEstimate"
                :fields="estimateNoteFieldList"
                type="Estimate"
              />

              <div class="grid grid-cols-1 gap-4 mt-4 md:grid-cols-2">
                <BaseInputGroup
                  label="Validity / Payment Note (Optional)"
                  :content-loading="isLoadingContent"
                >
                  <BaseInput
                    v-model="estimateStore.newEstimate.validity_note"
                    placeholder="e.g. Valid for 30 days"
                    :content-loading="isLoadingContent"
                  />
                </BaseInputGroup>

                <BaseInputGroup
                  label="Footer Registration / GSTIN (Optional)"
                  :content-loading="isLoadingContent"
                >
                  <BaseInput
                    v-model="estimateStore.newEstimate.footer_registration"
                    placeholder="e.g. Reg. No. / GSTIN"
                    :content-loading="isLoadingContent"
                  />
                </BaseInputGroup>
              </div>

              <SectionExtraFields
                :store="estimateStore"
                store-prop="newEstimate"
                section="terms_footer"
                :is-loading="isLoadingContent"
              />
            </div>

            <!-- Estimate Template Button -->
            <div>
              <TemplateSelectButton
                :store="estimateStore"
                store-prop="newEstimate"
                :is-mark-as-default="isMarkAsDefault"
              />
              <SelectTemplateModal />
            </div>
          </div>

          <div class="w-full lg:col-span-5 lg:flex lg:justify-end">
            <DocumentTotals
              :currency="estimateStore.newEstimate.selectedCurrency"
              :is-loading="isLoadingContent"
              :store="estimateStore"
              store-prop="newEstimate"
              tax-popup-type="estimate"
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
import {
  required,
  maxLength,
  helpers,
  requiredIf,
  decimal,
  email,
} from '@vuelidate/validators'
import useVuelidate from '@vuelidate/core'
import { useEstimateStore } from '../store'
import { useCompanyStore } from '@/scripts/stores/company.store'
import { useNotificationStore } from '@/scripts/stores/notification.store'
import { useBreakpoints } from '@/scripts/composables/use-breakpoints'
import {
  handleApiError,
  getErrorTranslationKey,
} from '@/scripts/utils/error-handling'
import EstimateBasicFields from '../components/EstimateBasicFields.vue'
import ExtensionSlot from '@/scripts/extensions/ExtensionSlot.vue'
import { useEntityContributions } from '@/scripts/extensions/runtime'
import { currencyCodeOf, entityFormContext } from '@/scripts/extensions/records'
import { useEntitySaveHooks } from '@/scripts/composables/use-entity-save-hooks'
import {
  DocumentItemsTable,
  DocumentFormActionBar,
  DocumentTotals,
  DocumentNotes,
  TemplateSelectButton,
  SelectTemplateModal,
  SectionExtraFields,
} from '../../../shared/document-form'

const estimateStore = useEstimateStore()
const companyStore = useCompanyStore()
const notificationStore = useNotificationStore()
const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const { isPhone } = useBreakpoints()

const estimateValidationScope = 'newEstimate'
const isSaving = ref<boolean>(false)
const isMarkAsDefault = ref<boolean>(false)

const estimateNoteFieldList = ref<string[]>(['customer', 'company', 'estimate'])

const isLoadingContent = computed<boolean>(
  () => estimateStore.isFetchingInitialSettings,
)

const pageTitle = computed<string>(() =>
  isEdit.value ? t('estimates.edit_estimate') : t('estimates.new_estimate'),
)

const isEdit = computed<boolean>(() => route.name === 'estimates.edit')

/** Module form actions, sections and save hooks; see registerEntityFormSection / registerEntitySaveHook. */
const extensionFormContext = entityFormContext('estimate', {
  isEdit: () => isEdit.value,
  record: () => estimateStore.newEstimate,
  total: () => estimateStore.getTotal,
  currencyCode: () => currencyCodeOf(estimateStore.newEstimate.selectedCurrency),
  date: () => estimateStore.newEstimate.estimate_date || null,
  dueDate: () => estimateStore.newEstimate.expiry_date || null,
})
const formActions = useEntityContributions('actions:form', 'estimate')
const saveHooks = useEntitySaveHooks()

const rules = computed(() => {
  const customerRules: Record<string, unknown> = {
    customer_email: {
      email: helpers.withMessage(t('validation.email'), email),
    },
  }

  const needsCustomerSelection =
    !estimateStore.newEstimate.is_walk_in && !String(estimateStore.newEstimate.customer_name ?? '').trim()

  if (needsCustomerSelection) {
    customerRules.customer_id = {
      required: helpers.withMessage(t('validation.required'), required),
    }
  } else {
    customerRules.customer_name = {
      required: helpers.withMessage(t('validation.required'), required),
    }
  }

  return {
    ...customerRules,
    estimate_date: {
      required: helpers.withMessage(t('validation.required'), required),
    },
    estimate_number: {
      required: helpers.withMessage(t('validation.required'), required),
    },
    reference_number: {
      maxLength: helpers.withMessage(t('validation.price_maxlength'), maxLength(255)),
    },
    exchange_rate: {
      required: requiredIf(() => estimateStore.showExchangeRate),
    },
  }
})

const v$ = useVuelidate(
  rules,
  computed(() => estimateStore.newEstimate) as any,
  { $scope: estimateValidationScope },
)

// Initialization
estimateStore.resetCurrentEstimate()
v$.value.$reset()

watch(
  () => estimateStore.newEstimate.is_walk_in,
  () => {
    v$.value.$reset()
  },
)
estimateStore.fetchEstimateInitialSettings(
  isEdit.value,
  { id: route.params.id as string, query: route.query as unknown as Record<string, string> },
)

watch(
  () => estimateStore.newEstimate.customer,
  (newVal) => {
    if (newVal && (newVal as unknown as Record<string, unknown>).currency) {
      estimateStore.newEstimate.selectedCurrency = (
        newVal as unknown as Record<string, unknown>
      ).currency as unknown as Record<string, unknown>
    }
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
      // The estimate is saved; module hooks cannot fail the save (see useEntitySaveHooks).
      const handled = await saveHooks.run('estimate', res.data.data, extensionFormContext)
      if (!handled) {
        router.push(`/admin/estimates/${res.data.data.id}/view`)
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
