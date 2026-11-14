<template>
  <div :class="['hs-shell', { dark: darkMode }]" dir="rtl">
    <div class="hs-container">

      <!-- ===== Header ===== -->
      <header class="hs-header">
        <div class="hs-brand">
          <div class="hs-logo-box">د</div>
          <div class="hs-brand-text">
            <span class="hs-brand-title">سامانه مدیریت درخواست‌های دسترسی</span>
            <span class="hs-brand-sub">وزارت آموزش و پرورش</span>
          </div>
        </div>
        <div class="hs-header-actions">
          <button class="hs-dark-toggle" @click="toggleDark" :title="darkMode ? 'حالت روشن' : 'حالت تاریک'">
            {{ darkMode ? '☀' : '🌙' }}
          </button>
          <button class="hs-back-btn" @click="$router.push({ name: 'accessRequestList' })">
            ← بازگشت به لیست
          </button>
        </div>
      </header>

      <!-- بارگذاری / خطا -->
      <div v-if="loading" class="hs-state-card">
        <div class="hs-spinner"></div>
        <p>در حال بارگذاری...</p>
      </div>
      <div v-else-if="loadError" class="hs-state-card hs-error">⚠ {{ loadError }}</div>

      <template v-if="!loading && !loadError">

        <!-- ===== Stepper ===== -->
        <div class="hs-card hs-stepper-card">
          <div class="hs-stepper">
            <div
              v-for="(step, i) in steps"
              :key="i"
              :class="['hs-step', {
                done:     currentStep > i || finalStatus === 'approved',
                active:   currentStep === i && !finalStatus,
                rejected: finalStatus === 'rejected' && currentStep === i,
              }]"
            >
              <div class="hs-step-connector" v-if="i > 0"></div>
              <div class="hs-step-circle">
                <span v-if="currentStep > i || finalStatus === 'approved'">✓</span>
                <span v-else-if="finalStatus === 'rejected' && currentStep === i">✗</span>
                <span v-else>{{ i + 1 }}</span>
              </div>
              <div class="hs-step-label">{{ step }}</div>
            </div>
          </div>
        </div>

        <!-- ===== وضعیت نهایی ===== -->
        <div v-if="finalStatus" :class="['hs-final-banner', finalStatus]">
          <span v-if="finalStatus === 'approved'">✓ درخواست تأیید نهایی و مختومه شد</span>
          <span v-if="finalStatus === 'rejected'">✗ درخواست رد شد</span>
          <span v-if="finalStatus === 'returned'">↩ درخواست بازگردانده شد</span>
        </div>

        <!-- ===== اطلاعات درخواست ===== -->
        <div class="hs-card">
          <div class="hs-section-head">مشخصات درخواست</div>
          <div class="hs-info-grid">
            <div class="hs-info-item">
              <span class="hs-info-label">نام و نام خانوادگی:</span>
              <span class="hs-info-val">{{ request.fullName }}</span>
            </div>
            <div class="hs-info-item">
              <span class="hs-info-label">کد ملی:</span>
              <span class="hs-info-val">{{ request.nationalCode }}</span>
            </div>
            <div class="hs-info-item">
              <span class="hs-info-label">شماره همراه:</span>
              <span class="hs-info-val">{{ request.mobile }}</span>
            </div>
            <div class="hs-info-item">
              <span class="hs-info-label">پست سازمانی:</span>
              <span class="hs-info-val">{{ request.position || '—' }}</span>
            </div>
            <div class="hs-info-item">
              <span class="hs-info-label">محل خدمت:</span>
              <span class="hs-info-val">{{ request.serviceLocation || '—' }}</span>
            </div>
            <div class="hs-info-item">
              <span class="hs-info-label">موضوع فرم:</span>
              <span class="hs-info-val">{{ subjectLabel }}</span>
            </div>
            <div class="hs-info-item">
              <span class="hs-info-label">سطح طبقه‌بندی:</span>
              <span class="hs-info-val">{{ classificationLabel }}</span>
            </div>
            <div class="hs-info-item">
              <span class="hs-info-label">حوزه دسترسی:</span>
              <span class="hs-info-val">{{ zoneLabel }}</span>
            </div>
            <div class="hs-info-item">
              <span class="hs-info-label">سطح دسترسی:</span>
              <span class="hs-info-val">{{ accessLevelLabel }}</span>
            </div>
            <div class="hs-info-item">
              <span class="hs-info-label">عنوان سامانه:</span>
              <span class="hs-info-val">{{ request.systemTitle }}</span>
            </div>
            <div class="hs-info-item">
              <span class="hs-info-label">نقش دسترسی:</span>
              <span class="hs-info-val">{{ request.accessRole }}</span>
            </div>
            <div class="hs-info-item">
              <span class="hs-info-label">درگاه ورود:</span>
              <span class="hs-info-val">{{ request.entryGateway }}</span>
            </div>
            <div class="hs-info-item">
              <span class="hs-info-label">نام کاربری:</span>
              <span class="hs-info-val">{{ request.username }}</span>
            </div>
            <div class="hs-info-item">
              <span class="hs-info-label">شماره نامه:</span>
              <span class="hs-info-val">{{ request.letterNumber }}</span>
            </div>
            <div class="hs-info-item">
              <span class="hs-info-label">تاریخ نامه:</span>
              <span class="hs-info-val">{{ request.letterDate }}</span>
            </div>
            <div class="hs-info-item" v-if="request.automationLetterNumber">
              <span class="hs-info-label">شماره نامه اتوماسیون:</span>
              <span class="hs-info-val">{{ request.automationLetterNumber }}</span>
            </div>
            <div class="hs-info-item" v-if="request.automationLetterDate">
              <span class="hs-info-label">تاریخ نامه اتوماسیون:</span>
              <span class="hs-info-val">{{ request.automationLetterDate }}</span>
            </div>
            <div class="hs-info-item">
              <span class="hs-info-label">صادره از واحد:</span>
              <span class="hs-info-val">{{ request.issuingUnit }}</span>
            </div>
          </div>
        </div>

        <!-- ===== تاریخچه بررسی ===== -->
        <div class="hs-card">
          <div class="hs-section-head">تاریخچه بررسی</div>
          <div class="hs-history">
            <div
              v-if="showCartableOwnerInHistory"
              :class="['hs-current-cartable', currentApproverAssigned ? 'ready' : 'missing']"
            >
              <span class="hs-current-cartable-label">وضعیت فعلی:</span>
              <template v-if="currentApproverAssigned">
                <span>در کارتابل {{ currentStepLabel }}:</span>
                <strong>{{ currentApprover.name }}</strong>
                <span v-if="currentApprover.nationalCode" class="hs-current-cartable-nc">({{ currentApprover.nationalCode }})</span>
              </template>
              <template v-else>
                <span>{{ missingCurrentApproverMessage }}</span>
              </template>
            </div>
            <div v-if="history.length === 0" class="hs-no-history">
              هنوز اقدامی انجام نشده است.
            </div>
            <div
              v-for="(item, i) in history"
              :key="i"
              :class="['hs-history-item', item.action]"
            >
              <div class="hs-history-side"></div>
              <div class="hs-history-body">
                <div class="hs-history-top">
                  <span class="hs-history-role">{{ item.roleName }}</span>
                  <span class="hs-history-sep">·</span>
                  <span class="hs-history-name">{{ item.name }}</span>
                  <span :class="['hs-history-badge', item.action]">{{ actionLabel(item.action) }}</span>
                  <span class="hs-history-date">{{ item.date }}</span>
                </div>
                <div v-if="item.comment" class="hs-history-comment">{{ item.comment }}</div>
              </div>
            </div>
          </div>
        </div>

        <!-- ===== پنل لغو (درخواست‌دهنده) ===== -->
        <div v-if="!finalStatus && isRequester && currentStep === 0" class="hs-card hs-action-card cancel-card">
          <div class="hs-section-head">حذف درخواست</div>
          <p class="hs-cancel-note">قبل از تأیید مدیر بالادستی می‌توانید درخواست را حذف کنید. درخواست حذف‌شده آرشیو می‌گردد.</p>
          <div class="hs-action-buttons">
            <button class="hs-btn hs-btn-cancel" @click="cancelRequest" :disabled="processing">
              <span v-if="processing && pendingAction === 'cancel'">در حال پردازش...</span>
              <span v-else>🗑 حذف درخواست</span>
            </button>
          </div>
          <div v-if="actionMessage" :class="['hs-action-result', actionSuccess ? 'success' : 'error']">
            {{ actionMessage }}
          </div>
        </div>

        <!-- ===== پنل اقدام مدیر ===== -->
        <div v-if="!finalStatus && isCurrentApprover" class="hs-card hs-action-card">
          <div class="hs-section-head">اقدام {{ steps[currentStep] }}</div>
          <div v-if="currentStep > 0 && request.managerIsManual" class="hs-manual-warn">
            ⚠ کدملی مدیر بالادستی این درخواست به صورت دستی وارد شده است. قبل از تأیید، صحت آن را بررسی نمایید.
          </div>
          <div class="hs-approver-row">
            <span class="hs-info-label">تأییدکننده:</span>
            <span class="hs-approver-name">{{ currentApprover.name }}</span>
            <span class="hs-approver-nc">({{ currentApprover.nationalCode }})</span>
          </div>
          <div class="hs-comment-area">
            <label class="hs-field-label">
              توضیحات
              <span class="hs-required-note">(در صورت رد یا بازگشت اجباری است)</span>
            </label>
            <textarea
              :class="['hs-comment-input', { 'hs-comment-required': commentError }]"
              v-model="actionComment"
              rows="3"
              placeholder="در صورت نیاز توضیحات خود را وارد کنید..."
            ></textarea>
            <span v-if="commentError" class="hs-comment-error">{{ commentError }}</span>
          </div>
          <div v-if="currentStep > 0" class="hs-activate-check">
            <label class="hs-activate-label">
              <input type="checkbox" v-model="confirmActivated" class="hs-activate-input" />
              {{ currentStep === 2 ? 'تأیید می‌کنم که دسترسی لازم را در سامانه' : 'تأیید می‌کنم که دسترسی لازم را در سامانه' }} <strong>{{ request.systemTitle || 'مربوطه' }}</strong> برای <strong>{{ request.fullName }}</strong> {{ currentStep === 2 ? 'فعال کردم.' : 'ایجاد کرده‌ام.' }}
            </label>
          </div>
          <div class="hs-action-buttons">
            <button class="hs-btn hs-btn-approve" @click="doAction('approved')" :disabled="processing || (currentStep > 0 && !confirmActivated)">
              <span v-if="processing && pendingAction === 'approved'">در حال پردازش...</span>
              <span v-else>✓ تأیید</span>
            </button>
            <button class="hs-btn hs-btn-return" @click="doAction('returned')" :disabled="processing">
              <span v-if="processing && pendingAction === 'returned'">در حال پردازش...</span>
              <span v-else>↩ بازگشت</span>
            </button>
            <button class="hs-btn hs-btn-reject" @click="doAction('rejected')" :disabled="processing">
              <span v-if="processing && pendingAction === 'rejected'">در حال پردازش...</span>
              <span v-else>✗ رد درخواست</span>
            </button>
          </div>
          <div v-if="actionMessage" :class="['hs-action-result', actionSuccess ? 'success' : 'error']">
            {{ actionMessage }}
          </div>
        </div>

        <!-- ===== پیام انتظار ===== -->
        <div v-if="!finalStatus && !isCurrentApprover && !isRequester" class="hs-card hs-waiting">
          <span class="hs-waiting-icon">⏳</span>
          در انتظار اقدام {{ steps[currentStep] }}
          <span v-if="currentApprover.name"> ({{ currentApprover.name }})</span>
        </div>

      </template>
    </div>
  </div>
</template>

<script>
import axios from 'axios'
import { mapGetters } from 'vuex'
import { apiHerasatUrl } from '@/constants/config'

function g2j(dateStr) {
  if (!dateStr) return ''
  const d = new Date(dateStr.replace(' ', 'T'))
  if (isNaN(d)) return dateStr
  let gy = d.getFullYear(), gm = d.getMonth() + 1, gd = d.getDate()
  const g_d_no = [31, 28 + (gy % 4 === 0 && (gy % 100 !== 0 || gy % 400 === 0) ? 1 : 0), 31, 30, 31, 30, 31, 31, 30, 31, 30, 31]
  let g_day_no = 365 * (gy - 1600) + Math.floor((gy - 1600 + 3) / 4) - Math.floor((gy - 1600 + 99) / 100) + Math.floor((gy - 1600 + 399) / 400)
  for (let i = 0; i < gm - 1; i++) g_day_no += g_d_no[i]
  g_day_no += gd - 1
  let j_day_no = g_day_no - 79
  let j_np = Math.floor(j_day_no / 12053); j_day_no %= 12053
  let jy = 979 + 33 * j_np + 4 * Math.floor(j_day_no / 1461)
  j_day_no %= 1461
  if (j_day_no >= 366) { jy += Math.floor((j_day_no - 1) / 365); j_day_no = (j_day_no - 1) % 365 }
  const j_d_no = [31, 31, 31, 31, 31, 31, 30, 30, 30, 30, 30, 29]
  let jm = 0
  for (jm = 0; jm < 11 && j_day_no >= j_d_no[jm]; jm++) j_day_no -= j_d_no[jm]
  const hh = String(d.getHours()).padStart(2, '0')
  const mm = String(d.getMinutes()).padStart(2, '0')
  return `${jy}/${String(jm + 1).padStart(2, '0')}/${String(j_day_no + 1).padStart(2, '0')} ${hh}:${mm}`
}

function firstFilled(...values) {
  return values.find(v => v !== undefined && v !== null && String(v).trim() !== '') || ''
}

export default {
  name: 'AccessRequestReview',
  data() {
    return {
      darkMode:      false,
      loading:       true,
      loadError:     '',
      steps:         ['مدیر بالادستی', 'مدیر پروژه', 'مسئول حراست'],
      currentStep:   0,
      finalStatus:   null,
      request:       {},
      approvers:     [null, null, null],
      history:       [],
      actionComment:      '',
      commentError:       '',
      confirmActivated:   false,
      processing:         false,
      pendingAction: null,
      actionMessage: '',
      actionSuccess: false,
    }
  },
  computed: {
    ...mapGetters(['currentUser']),
    myNationalCode() {
      const u = this.currentUser || {}
      return u.nationalCode || u.national_code || ''
    },
    currentApprover()    { return this.approvers[this.currentStep] || {} },
    currentStepLabel()   { return this.steps[this.currentStep] || '' },
    currentApproverAssigned() {
      const name = String(this.currentApprover.name || '').trim()
      return !!name && name !== 'تعریف نشده' && !name.includes('خطا')
    },
    showCartableOwnerInHistory() {
      return !this.finalStatus && (this.currentStep === 1 || this.currentStep === 2)
    },
    missingCurrentApproverMessage() {
      const role = this.currentStepLabel || 'تأییدکننده'
      if ((this.currentApprover.name || '').includes('خطا')) {
        return `خطا در دریافت کاربر کارتابل ${role}.`
      }
      return `برای ${role} کاربری تعیین نشده است.`
    },
    isRequester()        { return !!this.myNationalCode && this.myNationalCode === this.request.nationalCode },
    isCurrentApprover()  {
      const nc = this.currentApprover.nationalCode
      return !!nc && nc === this.myNationalCode
    },
    subjectLabel()       { return this.request.subject === 'hardware' ? 'تجهیزات سخت‌افزاری' : 'سامانه نرم‌افزاری' },
    classificationLabel() {
      const map = { normal: 'عادی', confidential: 'محرمانه', topSecret: 'خیلی‌محرمانه' }
      return map[this.request.classificationLevel] || this.request.classificationLevel || ''
    },
    zoneLabel() {
      const map = { region: 'منطقه', province: 'استان', headquarter: 'ستاد' }
      return map[this.request.accessZone] || ''
    },
    accessLevelLabel() {
      const map = { user: 'کاربر سیستم', admin: 'مدیر سیستم' }
      return map[this.request.accessLevel] || this.request.accessLevel || ''
    },
  },
  mounted() {
    this.darkMode = localStorage.getItem('hs-dark') === '1'
    this.loadRequest()
  },
  methods: {
    toggleDark() {
      this.darkMode = !this.darkMode
      localStorage.setItem('hs-dark', this.darkMode ? '1' : '0')
    },
    async loadRequest() {
      this.loading   = true
      this.loadError = ''
      try {
        const id  = this.$route.params.id
        const res = await axios.get(`${apiHerasatUrl}/AccessRequest/GetById`, { params: { id } })
        if (!res.data?.status) throw new Error('درخواست یافت نشد')

        const d = res.data.data
        const locationParts = [d.requester_province_name, d.requester_region_name].filter(Boolean)
        const zoneLocation = locationParts.join(' - ')
        const unitDescription = firstFilled(
          d.requester_unit_des,
          d.requester_unit_description,
          d.requester_unit,
          d.unit_des,
          d.unit_description
        )
        const serviceLocation = d.requester_unit_des || ''
        const issuingUnit = firstFilled(
          d.requester_issuing_unit,
          d.issuing_unit,
          zoneLocation,
          unitDescription
        )
        this.request = {
          id:                  d.id,
          letterNumber:        d.letter_number,
          letterDate:          d.letter_date,
          automationLetterNumber: d.automation_letter_number,
          automationLetterDate:   d.automation_letter_date,
          subject:             d.subject,
          classificationLevel: d.classification_level,
          accessZone:          d.access_zone,
          accessLevel:         d.access_level,
          systemCode:          d.system_code,
          systemTitle:         d.system_title,
          accessRole:          d.access_role,
          entryGateway:        d.entry_gateway,
          username:            d.username,
          fullName:            d.requester_full_name,
          nationalCode:        d.requester_national_code,
          mobile:              d.requester_mobile,
          position:            d.requester_position,
          provinceCode:        d.requester_province,
          regionCode:          d.requester_region,
          serviceLocation,
          issuingUnit,
          managerNationalCode: d.manager_national_code,
          managerFullName:     d.manager_full_name,
          managerPosition:     d.manager_position,
          managerIsManual:     d.manager_is_manual || false,
        }

        this.currentStep = Number(d.current_step)
        this.finalStatus = d.status !== 'pending' ? d.status : null

        this.history = (res.data.history || []).map(h => ({
          roleName: h.role_name,
          name:     h.approver_name,
          action:   h.action,
          comment:  h.comment,
          date:     g2j(h.created_at),
        }))

        if (!this.finalStatus) {
          const currentApprover = res.data.current_approver
          if (currentApprover) {
            this.$set(this.approvers, this.currentStep, {
              name: currentApprover.full_name || currentApprover.name || currentApprover.national_code || '',
              nationalCode: currentApprover.national_code || '',
            })
          }
          if (!this.currentApproverAssigned) {
            await this.loadApproverForStep(this.currentStep)
          }
        }
      } catch (e) {
        this.loadError = e?.response?.data?.message || 'خطا در دریافت اطلاعات درخواست'
      } finally {
        this.loading = false
      }
    },

    async loadApproverForStep(step) {
      try {
        if (step === 0) {
          if (this.request.managerNationalCode) {
            this.$set(this.approvers, 0, {
              name: this.request.managerFullName || this.request.managerNationalCode,
              nationalCode: this.request.managerNationalCode,
            })
            return
          }
          const res = await axios.get(`${apiHerasatUrl}/User/GetManager`, {
            params: { national_code: this.request.nationalCode }
          })
          const m = res.data?.manager
          this.$set(this.approvers, 0, m
            ? { name: m.full_name, nationalCode: m.national_code }
            : { name: 'تعریف نشده', nationalCode: '' })
        } else if (step === 1) {
          const res = await axios.get(`${apiHerasatUrl}/System/GetProjectManager`, {
            params: {
              system_code: this.request.systemCode,
              zone: this.request.accessZone,
              province_code: this.request.provinceCode,
              region_code: this.request.regionCode,
            }
          })
          const m = res.data?.manager
          this.$set(this.approvers, 1, m
            ? { name: m.full_name, nationalCode: m.national_code }
            : { name: 'تعریف نشده', nationalCode: '' })
        } else if (step === 2) {
          const res = await axios.get(`${apiHerasatUrl}/Security/GetOfficer`, {
            params: { zone: this.request.accessZone }
          })
          const o = res.data?.officer
          this.$set(this.approvers, 2, o
            ? { name: o.full_name, nationalCode: o.national_code }
            : { name: 'تعریف نشده', nationalCode: '' })
        }
      } catch {
        this.$set(this.approvers, step, { name: 'خطا در دریافت', nationalCode: '' })
      }
    },

    async doAction(action) {
      this.commentError = ''
      if ((action === 'rejected' || action === 'returned') && !this.actionComment.trim()) {
        this.commentError = 'توضیحات برای رد یا بازگشت الزامی است'
        return
      }
      this.processing    = true
      this.pendingAction = action
      this.actionMessage = ''
      try {
        const approver = this.currentApprover
        const res = await axios.post(`${apiHerasatUrl}/AccessRequest/DoAction`, {
          id:        this.request.id,
          step:      this.currentStep,
          action,
          role_name: this.steps[this.currentStep],
          comment:   this.actionComment,
        })
        if (!res.data?.status) throw new Error(res.data?.message || 'خطای سرور')

        this.history.push({
          roleName: this.steps[this.currentStep],
          name:     approver.name || '—',
          action,
          comment:  this.actionComment,
          date:     g2j(new Date().toISOString()),
        })

        const newStep   = res.data.current_step
        const newStatus = res.data.request_status

        if (newStatus !== 'pending') {
          this.finalStatus  = newStatus
          this.actionSuccess = newStatus === 'approved'
          this.actionMessage = newStatus === 'approved'
            ? 'درخواست تأیید نهایی و مختومه شد.'
            : newStatus === 'rejected' ? 'درخواست رد شد.' : 'درخواست بازگردانده شد.'
        } else {
          await this.loadApproverForStep(newStep)
          const next = this.approvers[newStep]
          this.actionSuccess  = action === 'approved'
          this.actionMessage  = action === 'approved'
            ? `درخواست به کارتابل ${this.steps[newStep]} (${next?.name || '—'}) ارسال شد.`
            : `درخواست به ${this.steps[newStep]} بازگردانده شد.`
          this.currentStep = newStep
        }
      } catch (e) {
        this.actionMessage = e?.response?.data?.message || 'خطا در ثبت اقدام'
        this.actionSuccess  = false
      } finally {
        this.actionComment    = ''
        this.confirmActivated = false
        this.processing       = false
        this.pendingAction    = null
      }
    },

    async cancelRequest() {
      this.processing    = true
      this.pendingAction = 'cancel'
      this.actionMessage = ''
      try {
        const res = await axios.post(`${apiHerasatUrl}/AccessRequest/Cancel`, {
          id: this.request.id,
        })
        console.log('[Cancel response]', res.data)
        if (!res.data?.status) throw new Error(res.data?.message || 'خطای سرور')
        this.actionSuccess = true
        this.actionMessage = 'درخواست حذف شد. در حال بازگشت به لیست...'
        setTimeout(() => this.$router.push({ name: 'accessRequestList' }), 1500)
      } catch (e) {
        this.actionSuccess = false
        this.actionMessage = e?.response?.data?.message || 'خطا در حذف درخواست'
      } finally {
        this.processing    = false
        this.pendingAction = null
      }
    },

    actionLabel(action) {
      const map = { approved: 'تأیید شد', rejected: 'رد شد', returned: 'بازگشت داده شد', cancelled: 'لغو شد' }
      return map[action] || action
    },
  },
}
</script>

<style scoped>
/* ===== CSS Variables ===== */
.hs-shell {
  --bg:        #eef2f7;
  --card:      #ffffff;
  --header-a:  #1a237e;
  --header-b:  #283593;
  --primary:   #1565c0;
  --primary-h: #0d47a1;
  --accent:    #2196f3;
  --text:      #1a1a2e;
  --text-2:    #475569;
  --text-3:    #94a3b8;
  --border:    #e2e8f0;
  --th-bg:     #f1f5f9;
  --shadow:    0 4px 24px rgba(0,0,0,0.08);
  --shadow-sm: 0 2px 8px rgba(0,0,0,0.06);
  --radius:    12px;
  font-family: 'IRANSans', 'Tahoma', sans-serif;
  min-height: 100vh;
  background: var(--bg);
  padding: 24px 16px;
  transition: background 0.3s;
}
.hs-shell.dark {
  --bg:        #0f172a;
  --card:      #1e293b;
  --header-a:  #0d1117;
  --header-b:  #161d2d;
  --primary:   #3b82f6;
  --primary-h: #2563eb;
  --accent:    #60a5fa;
  --text:      #f1f5f9;
  --text-2:    #94a3b8;
  --text-3:    #64748b;
  --border:    #334155;
  --th-bg:     #162032;
  --shadow:    0 4px 24px rgba(0,0,0,0.35);
  --shadow-sm: 0 2px 8px rgba(0,0,0,0.25);
}

.hs-container {
  max-width: 880px;
  margin: 0 auto;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

/* ===== Header ===== */
.hs-header {
  background: linear-gradient(135deg, var(--header-a), var(--header-b));
  border-radius: var(--radius);
  padding: 16px 20px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  box-shadow: var(--shadow);
}
.hs-brand { display: flex; align-items: center; gap: 12px; }
.hs-logo-box {
  width: 44px; height: 44px;
  background: rgba(255,255,255,0.15);
  border: 2px solid rgba(255,255,255,0.3);
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  font-size: 20px; font-weight: bold; color: #fff;
}
.hs-brand-text { display: flex; flex-direction: column; }
.hs-brand-title { font-size: 16px; font-weight: bold; color: #fff; }
.hs-brand-sub   { font-size: 11px; color: rgba(255,255,255,0.7); margin-top: 2px; }

.hs-header-actions { display: flex; align-items: center; gap: 10px; }
.hs-dark-toggle {
  width: 36px; height: 36px;
  border-radius: 50%;
  background: rgba(255,255,255,0.15);
  border: 1px solid rgba(255,255,255,0.3);
  color: #fff; font-size: 16px;
  cursor: pointer;
  display: flex; align-items: center; justify-content: center;
  transition: background 0.2s;
}
.hs-dark-toggle:hover { background: rgba(255,255,255,0.25); }
.hs-back-btn {
  background: rgba(255,255,255,0.18);
  border: 1px solid rgba(255,255,255,0.4);
  color: #fff;
  padding: 7px 16px;
  border-radius: 8px;
  font-size: 13px;
  font-family: inherit;
  cursor: pointer;
  font-weight: 500;
  transition: background 0.2s;
}
.hs-back-btn:hover { background: rgba(255,255,255,0.28); }

/* ===== Loading state ===== */
.hs-state-card {
  background: var(--card);
  border-radius: var(--radius);
  padding: 48px;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  color: var(--text-2);
  box-shadow: var(--shadow-sm);
}
.hs-spinner {
  width: 32px; height: 32px;
  border: 3px solid var(--border);
  border-top-color: var(--primary);
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }
.hs-error { color: #ef4444; }

/* ===== Card ===== */
.hs-card {
  background: var(--card);
  border-radius: var(--radius);
  box-shadow: var(--shadow-sm);
  border: 1px solid var(--border);
  overflow: hidden;
}

/* ===== Section Head ===== */
.hs-section-head {
  background: var(--th-bg);
  border-bottom: 1px solid var(--border);
  padding: 10px 18px;
  font-size: 13px;
  font-weight: bold;
  color: var(--text);
  letter-spacing: 0.01em;
}

/* ===== Stepper ===== */
.hs-stepper-card { padding: 20px 24px; }
.hs-stepper {
  display: flex;
  align-items: center;
  justify-content: center;
}
.hs-step {
  display: flex;
  flex-direction: column;
  align-items: center;
  position: relative;
  flex: 1;
}
.hs-step-connector {
  position: absolute;
  top: 20px;
  right: 50%;
  width: 100%;
  height: 2px;
  background: var(--border);
  z-index: 0;
  transition: background 0.3s;
}
.hs-step.done .hs-step-connector { background: #10b981; }

.hs-step-circle {
  width: 40px; height: 40px;
  border-radius: 50%;
  background: var(--border);
  color: var(--text-3);
  display: flex; align-items: center; justify-content: center;
  font-weight: bold;
  font-size: 15px;
  z-index: 1;
  position: relative;
  transition: all 0.3s;
  border: 2px solid transparent;
}
.hs-step.active .hs-step-circle {
  background: var(--primary);
  color: #fff;
  border-color: var(--primary);
  box-shadow: 0 0 0 4px rgba(21,101,192,0.15);
}
.hs-step.done .hs-step-circle {
  background: #10b981;
  color: #fff;
  border-color: #10b981;
}
.hs-step.rejected .hs-step-circle {
  background: #ef4444;
  color: #fff;
  border-color: #ef4444;
}
.hs-step-label {
  font-size: 11px;
  margin-top: 8px;
  color: var(--text-2);
  text-align: center;
  white-space: nowrap;
}
.hs-step.active .hs-step-label   { color: var(--primary); font-weight: bold; }
.hs-step.done .hs-step-label     { color: #10b981; }
.hs-step.rejected .hs-step-label { color: #ef4444; }

/* ===== Final Banner ===== */
.hs-final-banner {
  border-radius: var(--radius);
  padding: 14px 20px;
  text-align: center;
  font-size: 14px;
  font-weight: bold;
}
.hs-final-banner.approved { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }
.hs-final-banner.rejected { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
.hs-final-banner.returned { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
.hs-final-banner.cancelled{ background: #f3f4f6; color: #374151; border: 1px solid #d1d5db; }

.hs-shell.dark .hs-final-banner.approved { background: rgba(16,185,129,0.15); color: #34d399; border-color: rgba(16,185,129,0.3); }
.hs-shell.dark .hs-final-banner.rejected { background: rgba(239,68,68,0.15);  color: #f87171; border-color: rgba(239,68,68,0.3); }
.hs-shell.dark .hs-final-banner.returned { background: rgba(251,191,36,0.15); color: #fbbf24; border-color: rgba(251,191,36,0.3); }
.hs-shell.dark .hs-final-banner.cancelled{ background: rgba(107,114,128,0.1); color: #9ca3af; border-color: rgba(107,114,128,0.2); }

/* ===== Info Grid ===== */
.hs-info-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0;
}
.hs-info-item {
  padding: 10px 16px;
  border-bottom: 1px solid var(--border);
  border-left: 1px solid var(--border);
  display: flex;
  /* flex-direction: column; */
  gap: 3px;
}
.hs-info-item:nth-child(3n+1) { border-left: none; }
.hs-info-label {
  font-size: 11px;
  font-weight: 600;
  color: var(--text-2);
  letter-spacing: 0.01em;
}
.hs-info-val {
  font-size: 13px;
  color: var(--text);
}

/* ===== History ===== */
.hs-history { padding: 14px 16px; display: flex; flex-direction: column; gap: 10px; }
.hs-no-history { color: var(--text-2); font-size: 13px; padding: 6px 0; }
.hs-current-cartable {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
  border: 1px solid var(--border);
  border-radius: 8px;
  padding: 10px 14px;
  font-size: 12.5px;
  color: var(--text);
}
.hs-current-cartable.ready {
  background: rgba(21,101,192,0.06);
  border-color: rgba(21,101,192,0.18);
}
.hs-current-cartable.missing {
  background: #fef3c7;
  border-color: #fcd34d;
  color: #92400e;
}
.hs-current-cartable-label { font-weight: bold; color: var(--text-2); }
.hs-current-cartable strong { color: var(--primary); }
.hs-current-cartable-nc { color: var(--text-2); font-size: 12px; }
.hs-shell.dark .hs-current-cartable.ready {
  background: rgba(59,130,246,0.12);
  border-color: rgba(59,130,246,0.24);
}
.hs-shell.dark .hs-current-cartable.missing {
  background: rgba(251,191,36,0.12);
  border-color: rgba(251,191,36,0.28);
  color: #fbbf24;
}
.hs-shell.dark .hs-current-cartable-label,
.hs-shell.dark .hs-current-cartable-nc { color: var(--text-3); }
.hs-history-item {
  display: flex;
  gap: 0;
  border-radius: 8px;
  overflow: hidden;
  border: 1px solid var(--border);
}
.hs-history-side {
  width: 4px;
  flex-shrink: 0;
}
.hs-history-item.approved .hs-history-side { background: #10b981; }
.hs-history-item.rejected .hs-history-side { background: #ef4444; }
.hs-history-item.returned .hs-history-side { background: #f59e0b; }

.hs-history-body { padding: 10px 14px; flex: 1; }
.hs-history-top {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
.hs-history-role { font-weight: bold; font-size: 12.5px; color: var(--text); }
.hs-history-sep  { color: var(--text-3); }
.hs-history-name { font-size: 12.5px; color: var(--text-2); }
.hs-history-date { font-size: 11px; color: var(--text-3); margin-right: auto; }
.hs-history-badge {
  font-size: 11px;
  padding: 2px 10px;
  border-radius: 20px;
  font-weight: bold;
}
.hs-history-badge.approved { background: #d1fae5; color: #065f46; }
.hs-history-badge.rejected { background: #fee2e2; color: #991b1b; }
.hs-history-badge.returned { background: #fef3c7; color: #92400e; }
.hs-shell.dark .hs-history-badge.approved { background: rgba(16,185,129,0.15); color: #34d399; }
.hs-shell.dark .hs-history-badge.rejected { background: rgba(239,68,68,0.15);  color: #f87171; }
.hs-shell.dark .hs-history-badge.returned { background: rgba(251,191,36,0.15); color: #fbbf24; }

.hs-history-comment {
  font-size: 12px;
  color: var(--text-2);
  margin-top: 8px;
  padding-top: 8px;
  border-top: 1px solid var(--border);
}

/* ===== Action Cards ===== */
.hs-action-card { padding: 0; }
.hs-action-card .hs-section-head { margin-bottom: 0; }
.hs-approver-row {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 18px;
  font-size: 13px;
  border-bottom: 1px solid var(--border);
}
.hs-approver-name { font-weight: bold; color: var(--text); }
.hs-approver-nc   { font-size: 12px; color: var(--text-2); }

.hs-cancel-note {
  padding: 10px 18px;
  font-size: 12.5px;
  color: #92400e;
  border-bottom: 1px solid var(--border);
}
.hs-shell.dark .hs-cancel-note { color: #fbbf24; }

.hs-comment-area { padding: 12px 18px; }
.hs-field-label {
  display: block;
  font-size: 12px;
  font-weight: 600;
  color: var(--text-2);
  margin-bottom: 6px;
}
.hs-comment-input {
  width: 100%;
  border: 1px solid var(--border);
  border-radius: 8px;
  padding: 8px 12px;
  font-family: inherit;
  font-size: 12.5px;
  resize: vertical;
  direction: rtl;
  box-sizing: border-box;
  background: var(--bg);
  color: var(--text);
  transition: border-color 0.2s;
}
.hs-comment-input:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(21,101,192,0.1); }

.hs-action-buttons {
  display: flex;
  gap: 10px;
  padding: 14px 18px;
  flex-wrap: wrap;
}
.hs-btn {
  padding: 9px 22px;
  font-size: 13px;
  font-family: inherit;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  font-weight: bold;
  transition: all 0.2s;
}
.hs-btn:disabled { opacity: 0.55; cursor: not-allowed; transform: none !important; }
.hs-btn:not(:disabled):hover { transform: translateY(-1px); }

.hs-btn-approve { background: #10b981; color: #fff; }
.hs-btn-approve:not(:disabled):hover { background: #059669; }
.hs-btn-return  { background: #f59e0b; color: #fff; }
.hs-btn-return:not(:disabled):hover  { background: #d97706; }
.hs-btn-reject  { background: #ef4444; color: #fff; }
.hs-btn-reject:not(:disabled):hover  { background: #dc2626; }
.hs-btn-cancel  { background: #6b7280; color: #fff; }
.hs-btn-cancel:not(:disabled):hover  { background: #4b5563; }

.hs-action-result {
  margin: 0 18px 14px;
  padding: 10px 14px;
  border-radius: 8px;
  font-size: 13px;
}
.hs-action-result.success { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }
.hs-action-result.error   { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
.hs-shell.dark .hs-action-result.success { background: rgba(16,185,129,0.15); color: #34d399; border-color: rgba(16,185,129,0.3); }
.hs-shell.dark .hs-action-result.error   { background: rgba(251,191,36,0.1);  color: #fbbf24; border-color: rgba(251,191,36,0.2); }

/* ===== Waiting ===== */
.hs-waiting {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 16px 20px;
  font-size: 13px;
  color: var(--text-2);
  border-radius: var(--radius) !important;
}
.hs-waiting-icon { font-size: 18px; }

@media (max-width: 600px) {
  .hs-info-grid { grid-template-columns: repeat(2, 1fr); }
  .hs-info-item:nth-child(3n+1) { border-left: 1px solid var(--border); }
  .hs-info-item:nth-child(2n+1) { border-left: none; }
}

/* ===== تأیید فعال‌سازی سامانه ===== */
.hs-activate-check {
  margin: 0 16px 12px;
  padding: 10px 14px;
  background: #f0f9ff;
  border: 1px solid #bae6fd;
  border-radius: 8px;
}
.hs-activate-label {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 13px;
  color: #0369a1;
  cursor: pointer;
  line-height: 1.5;
}
.hs-activate-input { width: 16px; height: 16px; cursor: pointer; flex-shrink: 0; accent-color: #0369a1; }
.hs-shell.dark .hs-activate-check { background: rgba(14,165,233,0.1); border-color: rgba(14,165,233,0.3); }
.hs-shell.dark .hs-activate-label { color: #38bdf8; }

/* ===== هشدار ورود دستی مدیر ===== */
.hs-manual-warn {
  margin: 10px 16px 0;
  padding: 10px 14px;
  background: #fffbeb;
  border: 1px solid #fcd34d;
  border-radius: 8px;
  font-size: 12.5px;
  color: #92400e;
  line-height: 1.5;
}
.hs-shell.dark .hs-manual-warn {
  background: rgba(251,191,36,0.1);
  border-color: rgba(251,191,36,0.3);
  color: #fbbf24;
}


.hs-required-note { font-size: 11px; color: #ef4444; font-weight: normal; margin-right: 6px; }
.hs-comment-required { border-color: #ef4444 !important; background: #fff5f5 !important; }
.hs-comment-error { font-size: 12px; color: #ef4444; margin-top: 4px; display: block; }
.hs-step-connector {
  right: auto !important;
  left: 50% !important;
}

.hs-step.done .hs-step-connector,
.hs-step.active .hs-step-connector,
.hs-step.rejected .hs-step-connector {
  background: #10b981 !important;
}
</style>