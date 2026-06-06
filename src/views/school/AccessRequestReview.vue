<template>
  <div class="review-wrapper" dir="rtl">
    <div class="review-page">

      <!-- ===== Header ===== -->
      <div class="form-header">
        <div class="header-right">مرکز حراست وزارت آموزش و پرورش</div>
        <div class="header-left">
          <button class="back-btn" @click="$router.push({ name: 'accessRequestList' })">← بازگشت</button>
          بررسی درخواست دسترسی
        </div>
      </div>

      <!-- ===== بارگذاری / خطا ===== -->
      <div v-if="loading" class="empty-state">در حال بارگذاری...</div>
      <div v-else-if="loadError" class="empty-state load-error">{{ loadError }}</div>

      <template v-if="!loading && !loadError">

      <!-- ===== نوار وضعیت ===== -->
      <div class="stepper">
        <div
          v-for="(step, i) in steps"
          :key="i"
          :class="['step-item', { active: currentStep === i, done: currentStep > i, rejected: isRejected && currentStep === i }]"
        >
          <div class="step-circle">{{ i + 1 }}</div>
          <div class="step-label">{{ step }}</div>
          <div class="step-line" v-if="i < steps.length - 1"></div>
        </div>
      </div>

      <!-- ===== وضعیت نهایی ===== -->
      <div v-if="finalStatus" :class="['final-status', finalStatus]">
        <span v-if="finalStatus === 'approved'">✓ درخواست تأیید و مختومه شد</span>
        <span v-if="finalStatus === 'rejected'">✗ درخواست رد شد</span>
        <span v-if="finalStatus === 'returned'">↩ درخواست بازگردانده شد</span>
        <span v-if="finalStatus === 'cancelled'">✕ درخواست لغو شد</span>
      </div>

      <!-- ===== اطلاعات درخواست ===== -->
      <div class="section-title">مشخصات درخواست</div>
      <div class="info-grid">
        <div class="info-row">
          <div class="info-cell">
            <span class="info-label">نام و نام خانوادگی:</span>
            <span class="info-val">{{ request.fullName }}</span>
          </div>
          <div class="info-cell">
            <span class="info-label">کد ملی:</span>
            <span class="info-val">{{ request.nationalCode }}</span>
          </div>
          <div class="info-cell">
            <span class="info-label">شماره همراه:</span>
            <span class="info-val">{{ request.mobile }}</span>
          </div>
        </div>
        <div class="info-row">
          <div class="info-cell">
            <span class="info-label">موضوع فرم:</span>
            <span class="info-val">{{ subjectLabel }}</span>
          </div>
          <div class="info-cell">
            <span class="info-label">سطح طبقه‌بندی:</span>
            <span class="info-val">{{ classificationLabel }}</span>
          </div>
          <div class="info-cell">
            <span class="info-label">حوزه دسترسی:</span>
            <span class="info-val">{{ zoneLabel }}</span>
          </div>
        </div>
        <div class="info-row">
          <div class="info-cell">
            <span class="info-label">سطح دسترسی:</span>
            <span class="info-val">{{ accessLevelLabel }}</span>
          </div>
          <div class="info-cell">
            <span class="info-label">عنوان سامانه:</span>
            <span class="info-val">{{ request.systemTitle }}</span>
          </div>
          <div class="info-cell">
            <span class="info-label">نقش دسترسی:</span>
            <span class="info-val">{{ request.accessRole }}</span>
          </div>
        </div>
        <div class="info-row">
          <div class="info-cell">
            <span class="info-label">درگاه ورود:</span>
            <span class="info-val">{{ request.entryGateway }}</span>
          </div>
          <div class="info-cell">
            <span class="info-label">نام کاربری:</span>
            <span class="info-val">{{ request.username }}</span>
          </div>
          <div class="info-cell">
            <span class="info-label">شماره نامه:</span>
            <span class="info-val">{{ request.letterNumber }}</span>
          </div>
        </div>
        <div class="info-row">
          <div class="info-cell">
            <span class="info-label">تاریخ نامه:</span>
            <span class="info-val">{{ request.letterDate }}</span>
          </div>
          <div class="info-cell">
            <span class="info-label">صادره از واحد:</span>
            <span class="info-val">{{ request.issuingUnit }}</span>
          </div>
          <div class="info-cell"></div>
        </div>
      </div>

      <!-- ===== تاریخچه اقدامات ===== -->
      <div class="section-title">تاریخچه بررسی</div>
      <div class="history-list">
        <div v-if="history.length === 0" class="no-history">هنوز اقدامی انجام نشده</div>
        <div v-for="(item, i) in history" :key="i" :class="['history-item', item.action]">
          <div class="history-header">
            <span class="history-role">{{ item.roleName }}</span>
            <span class="history-name">{{ item.name }}</span>
            <span :class="['history-badge', item.action]">{{ actionLabel(item.action) }}</span>
            <span class="history-date">{{ item.date }}</span>
          </div>
          <div v-if="item.comment" class="history-comment">{{ item.comment }}</div>
        </div>
      </div>

      <!-- ===== پنل لغو توسط درخواست‌دهنده ===== -->
      <div v-if="!finalStatus && isRequester && currentStep === 0" class="action-panel">
        <div class="section-title">لغو درخواست</div>
        <div class="cancel-note">قبل از تأیید مدیر بالادستی می‌توانید درخواست را لغو کنید.</div>
        <div class="action-buttons">
          <button class="btn-cancel" @click="cancelRequest" :disabled="processing">
            <span v-if="processing && pendingAction === 'cancel'">در حال پردازش...</span>
            <span v-else>✕ لغو درخواست</span>
          </button>
        </div>
        <div v-if="actionMessage" :class="['action-result', actionSuccess ? 'success' : 'error']">
          {{ actionMessage }}
        </div>
      </div>

      <!-- ===== پنل اقدام مدیر ===== -->
      <div v-if="!finalStatus && isCurrentApprover" class="action-panel">
        <div class="section-title">اقدام {{ steps[currentStep] }}</div>
        <div class="current-approver">
          <span class="info-label">{{ steps[currentStep] }}:</span>
          <span class="info-val">{{ currentApprover.name }} ({{ currentApprover.nationalCode }})</span>
        </div>

        <div class="comment-area">
          <label class="field-label">توضیحات (اختیاری):</label>
          <textarea
            class="comment-input"
            v-model="actionComment"
            rows="3"
            placeholder="در صورت نیاز توضیحات خود را وارد کنید..."
          ></textarea>
        </div>

        <div class="action-buttons">
          <button class="btn-approve" @click="doAction('approved')" :disabled="processing">
            <span v-if="processing && pendingAction === 'approved'">در حال پردازش...</span>
            <span v-else>✓ تأیید</span>
          </button>
          <button class="btn-return" @click="doAction('returned')" :disabled="processing">
            <span v-if="processing && pendingAction === 'returned'">در حال پردازش...</span>
            <span v-else>↩ بازگشت</span>
          </button>
          <button class="btn-reject" @click="doAction('rejected')" :disabled="processing">
            <span v-if="processing && pendingAction === 'rejected'">در حال پردازش...</span>
            <span v-else>✗ رد درخواست</span>
          </button>
        </div>

        <div v-if="actionMessage" :class="['action-result', actionSuccess ? 'success' : 'error']">
          {{ actionMessage }}
        </div>
      </div>

      <!-- ===== پیام انتظار برای سایر کاربران ===== -->
      <div v-if="!finalStatus && !isCurrentApprover && !isRequester" class="waiting-panel">
        در انتظار اقدام {{ steps[currentStep] }} ({{ currentApprover.name || 'تعریف نشده' }})
      </div>

      </template><!-- end v-if="!loading && !loadError" -->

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
  return `${jy}/${String(jm + 1).padStart(2, '0')}/${String(j_day_no + 1).padStart(2, '0')}`
}

export default {
  name: 'AccessRequestReview',
  data() {
    return {
      loading:      true,
      loadError:    '',
      steps:        ['مدیر بالادستی', 'مدیر پروژه', 'مسئول حراست'],
      currentStep:  0,
      finalStatus:  null,
      request:      {},
      approvers:    [null, null, null],
      history:      [],
      actionComment: '',
      processing:   false,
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
    currentApprover() { return this.approvers[this.currentStep] || {} },
    isRejected()      { return this.finalStatus === 'rejected' },
    isRequester()     { return !!this.myNationalCode && this.myNationalCode === this.request.nationalCode },
    isCurrentApprover() {
      const nc = this.currentApprover.nationalCode
      return !!nc && nc === this.myNationalCode
    },
    subjectLabel() {
      return this.request.subject === 'hardware' ? 'تجهیزات سخت‌افزاری' : 'سامانه نرم‌افزاری'
    },
    classificationLabel() {
      return this.request.classificationLevel === 'confidential' ? 'محرمانه' : 'خیلی‌محرمانه'
    },
    zoneLabel() {
      const map = { region: 'منطقه', province: 'استان', headquarter: 'ستاد' }
      return map[this.request.accessZone] || ''
    },
    accessLevelLabel() {
      return this.request.accessLevel === 'user' ? 'کاربر سیستم' : 'مدیر سیستم'
    },
  },
  async mounted() {
    await this.loadRequest()
  },
  methods: {
    async loadRequest() {
      this.loading   = true
      this.loadError = ''
      try {
        const id  = this.$route.params.id
        const res = await axios.get(`${apiHerasatUrl}/AccessRequest/GetById`, { params: { id } })
        if (!res.data?.status) throw new Error('درخواست یافت نشد')

        const d = res.data.data
        this.request = {
          id:                  d.id,
          letterNumber:        d.letter_number,
          letterDate:          d.letter_date,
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
          issuingUnit:         [d.requester_province, d.requester_region].filter(Boolean).join(' - '),
        }

        this.currentStep = Number(d.current_step)
        this.finalStatus = d.status !== 'pending' ? d.status : null

        // تاریخچه
        this.history = (res.data.history || []).map(h => ({
          roleName: h.role_name,
          name:     h.approver_name,
          action:   h.action,
          comment:  h.comment,
          date:     g2j(h.created_at),
        }))

        // approver مرحله جاری
        if (!this.finalStatus) {
          await this.loadApproverForStep(this.currentStep)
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
          const res = await axios.get(`${apiHerasatUrl}/User/GetManager`, {
            params: { national_code: this.request.nationalCode }
          })
          const m = res.data?.manager
          this.$set(this.approvers, 0, m
            ? { name: m.full_name, nationalCode: m.national_code }
            : { name: 'تعریف نشده', nationalCode: '' })
        } else if (step === 1) {
          const res = await axios.get(`${apiHerasatUrl}/System/GetProjectManager`, {
            params: { system_code: this.request.systemCode, zone: this.request.accessZone }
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
      this.processing    = true
      this.pendingAction = action
      this.actionMessage = ''
      try {
        const approver = this.currentApprover
        const res = await axios.post(`${apiHerasatUrl}/AccessRequest/DoAction`, {
          id:                     this.request.id,
          step:                   this.currentStep,
          action,
          role_name:              this.steps[this.currentStep],
          approver_national_code: approver.nationalCode || '',
          approver_name:          approver.name         || '',
          comment:                this.actionComment,
        })

        if (!res.data?.status) throw new Error(res.data?.message || 'خطای سرور')

        // افزودن به تاریخچه محلی
        this.history.push({
          roleName: this.steps[this.currentStep],
          name:     approver.name || '—',
          action,
          comment:  this.actionComment,
          date:     new Date().toISOString().slice(0, 10),
        })

        const newStep   = res.data.current_step
        const newStatus = res.data.request_status

        if (newStatus !== 'pending') {
          this.finalStatus  = newStatus
          this.actionMessage = newStatus === 'approved'
            ? 'درخواست تأیید نهایی و مختومه شد.'
            : newStatus === 'rejected'
              ? 'درخواست رد شد.'
              : 'درخواست بازگردانده شد.'
          this.actionSuccess = newStatus === 'approved'
        } else {
          await this.loadApproverForStep(newStep)
          const next = this.approvers[newStep]
          if (action === 'approved') {
            this.actionMessage = `درخواست به کارتابل ${this.steps[newStep]} (${next?.name || '—'}) ارسال شد.`
            this.actionSuccess  = true
          } else {
            this.actionMessage = `درخواست به ${this.steps[newStep]} بازگردانده شد.`
            this.actionSuccess  = false
          }
          this.currentStep = newStep
        }
      } catch (e) {
        this.actionMessage = e?.response?.data?.message || 'خطا در ثبت اقدام'
        this.actionSuccess  = false
      } finally {
        this.actionComment = ''
        this.processing    = false
        this.pendingAction = null
      }
    },

    async cancelRequest() {
      this.processing    = true
      this.pendingAction = 'cancel'
      this.actionMessage = ''
      try {
        const res = await axios.post(`${apiHerasatUrl}/AccessRequest/Cancel`, {
          id:                     this.request.id,
          requester_national_code: this.myNationalCode,
        })
        if (!res.data?.status) throw new Error(res.data?.message || 'خطای سرور')
        this.finalStatus   = 'cancelled'
        this.actionSuccess = true
        this.actionMessage = 'درخواست با موفقیت لغو شد.'
      } catch (e) {
        this.actionSuccess = false
        this.actionMessage = e?.response?.data?.message || 'خطا در لغو درخواست'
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
.review-wrapper {
  background: #f5f5f5;
  min-height: 100vh;
  padding: 20px;
  font-family: 'IRANSans', 'Tahoma', sans-serif;
}
.review-page {
  background: #fff;
  border: 2px solid #333;
  max-width: 900px;
  margin: 0 auto;
  font-size: 13px;
  color: #111;
}

.empty-state  { text-align: center; color: #888; padding: 40px 0; font-size: 13px; }
.load-error   { color: #721c24; }

/* ===== Header ===== */
.form-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  border-bottom: 2px solid #333;
  padding: 8px 14px;
  background: #f0f0f0;
}
.header-right, .header-left {
  font-weight: bold;
  font-size: 13px;
  display: flex;
  align-items: center;
  gap: 10px;
}
.back-btn {
  background: #fff;
  color: #0055a5;
  border: 1px solid #0055a5;
  padding: 4px 12px;
  font-size: 12px;
  font-family: inherit;
  border-radius: 4px;
  cursor: pointer;
}
.back-btn:hover { background: #e8f0ff; }

/* ===== Stepper ===== */
.stepper {
  display: flex;
  align-items: flex-start;
  justify-content: center;
  padding: 16px 20px 10px;
  border-bottom: 1px solid #ddd;
  gap: 0;
}
.step-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  position: relative;
  flex: 1;
}
.step-circle {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  background: #ccc;
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: bold;
  font-size: 14px;
  z-index: 1;
}
.step-item.active .step-circle { background: #0055a5; }
.step-item.done .step-circle { background: #28a745; }
.step-item.rejected .step-circle { background: #dc3545; }
.step-label {
  font-size: 11px;
  margin-top: 5px;
  text-align: center;
  color: #555;
}
.step-item.active .step-label { color: #0055a5; font-weight: bold; }
.step-item.done .step-label { color: #28a745; }
.step-line {
  position: absolute;
  top: 16px;
  left: -50%;
  width: 100%;
  height: 2px;
  background: #ccc;
  z-index: 0;
}
.step-item.done .step-line { background: #28a745; }

/* ===== وضعیت نهایی ===== */
.final-status {
  text-align: center;
  padding: 12px;
  font-size: 15px;
  font-weight: bold;
  border-bottom: 1px solid #ddd;
}
.final-status.approved { background: #d4edda; color: #155724; }
.final-status.rejected { background: #f8d7da; color: #721c24; }

/* ===== عنوان بخش ===== */
.section-title {
  background: #e8e8e8;
  border-bottom: 1px solid #555;
  border-top: 1px solid #555;
  padding: 5px 14px;
  font-weight: bold;
  font-size: 12.5px;
}

/* ===== grid اطلاعات ===== */
.info-grid { padding: 0; }
.info-row {
  display: flex;
  border-bottom: 1px solid #eee;
}
.info-cell {
  flex: 1;
  padding: 7px 12px;
  border-left: 1px solid #eee;
  display: flex;
  align-items: center;
  gap: 6px;
  min-width: 0;
}
.info-cell:last-child { border-left: none; }
.info-label {
  font-weight: bold;
  white-space: nowrap;
  font-size: 12px;
  color: #444;
}
.info-val {
  font-size: 12.5px;
  color: #111;
}

/* ===== تاریخچه ===== */
.history-list { padding: 10px 14px; }
.no-history { color: #888; font-size: 12px; padding: 6px 0; }
.history-item {
  border: 1px solid #ddd;
  border-radius: 6px;
  padding: 8px 12px;
  margin-bottom: 8px;
}
.history-item.approved { border-color: #28a745; }
.history-item.rejected { border-color: #dc3545; }
.history-item.returned { border-color: #ffc107; }
.history-header {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}
.history-role { font-weight: bold; font-size: 12px; }
.history-name { font-size: 12px; color: #555; }
.history-date { font-size: 11px; color: #888; margin-right: auto; }
.history-badge {
  font-size: 11px;
  padding: 2px 8px;
  border-radius: 10px;
  font-weight: bold;
}
.history-badge.approved { background: #d4edda; color: #155724; }
.history-badge.rejected { background: #f8d7da; color: #721c24; }
.history-badge.returned { background: #fff3cd; color: #856404; }
.history-comment {
  font-size: 12px;
  color: #444;
  margin-top: 6px;
  padding-top: 6px;
  border-top: 1px solid #eee;
}

/* ===== پنل اقدام ===== */
.action-panel { padding: 0 14px 14px; }
.current-approver {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 0 6px;
  font-size: 13px;
}
.comment-area { margin: 10px 0; }
.field-label {
  display: block;
  font-weight: bold;
  font-size: 12px;
  margin-bottom: 4px;
}
.comment-input {
  width: 100%;
  border: 1px solid #bbb;
  border-radius: 4px;
  padding: 7px 10px;
  font-family: inherit;
  font-size: 12px;
  resize: vertical;
  direction: rtl;
  box-sizing: border-box;
}
.comment-input:focus { outline: none; border-color: #0055a5; }

.action-buttons {
  display: flex;
  gap: 10px;
  margin-top: 12px;
  flex-wrap: wrap;
}
.btn-approve, .btn-return, .btn-reject {
  padding: 9px 24px;
  font-size: 13px;
  font-family: inherit;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-weight: bold;
  transition: opacity 0.2s;
}
.btn-approve { background: #28a745; color: #fff; }
.btn-return  { background: #ffc107; color: #333; }
.btn-reject  { background: #dc3545; color: #fff; }
.btn-approve:disabled, .btn-return:disabled, .btn-reject:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
.btn-approve:hover:not(:disabled) { background: #1e7e34; }
.btn-return:hover:not(:disabled)  { background: #e0a800; }
.btn-reject:hover:not(:disabled)  { background: #bd2130; }

.action-result {
  margin-top: 12px;
  padding: 9px 14px;
  border-radius: 4px;
  font-size: 13px;
}
.action-result.success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
.action-result.error   { background: #fff3cd; color: #856404; border: 1px solid #ffeeba; }

.final-status.cancelled { background: #e2e3e5; color: #383d41; }
.final-status.returned  { background: #fff3cd; color: #856404; }

.cancel-note { font-size: 12px; color: #856404; padding: 8px 0 4px; }
.btn-cancel {
  background: #6c757d; color: #fff;
  border: none; padding: 9px 24px;
  font-size: 13px; font-family: inherit;
  border-radius: 4px; cursor: pointer; font-weight: bold;
}
.btn-cancel:hover:not(:disabled) { background: #545b62; }
.btn-cancel:disabled { opacity: 0.6; cursor: not-allowed; }

.waiting-panel {
  padding: 14px 16px;
  margin: 10px 14px;
  background: #f8f9fa;
  border: 1px solid #dee2e6;
  border-radius: 4px;
  color: #555;
  font-size: 13px;
}
</style>
