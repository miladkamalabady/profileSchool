<template>
  <div>
    <!-- ── فیلترها ── -->
    <div class="rr-filters">
      <input v-model="search" class="rr-input" placeholder="جستجو (نام، کد ملی، سامانه)..." />
      <select v-model="filterStatus" class="rr-select">
        <option value="">همه وضعیت‌ها</option>
        <option v-for="s in statuses" :key="s.v" :value="s.v">{{ s.l }}</option>
      </select>
      <button class="rr-btn rr-btn-primary" @click="load">🔄 به‌روزرسانی</button>
    </div>

    <!-- ── کارت‌های آمار ── -->
    <div class="rr-stats">
      <div class="rr-stat-card" v-for="s in summaryCards" :key="s.label">
        <div class="rr-stat-num">{{ s.value }}</div>
        <div class="rr-stat-label">{{ s.label }}</div>
      </div>
    </div>

    <!-- ── جدول ── -->
    <div class="rr-card">
      <div v-if="loading" class="rr-state"><div class="rr-spinner"></div> در حال بارگذاری...</div>
      <div v-else-if="error" class="rr-state rr-error">⚠ {{ error }}</div>
      <div v-else-if="filtered.length === 0" class="rr-state">درخواستی یافت نشد.</div>
      <div v-else class="rr-table-wrap">
        <table class="rr-table">
          <thead>
            <tr>
              <th>#</th>
              <th>نام کاربر</th>
              <th>کد ملی</th>
              <th>سامانه</th>
              <th>نقش درخواستی</th>
              <th>تاریخ</th>
              <th>وضعیت</th>
              <th>در کارتابل</th>
              <th>عملیات</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(req, i) in filtered" :key="req.id || i">
              <td>{{ i + 1 }}</td>
              <td>{{ req.user_full_name || req.requester_full_name || '—' }}</td>
              <td>{{ req.requester_national_code || '—' }}</td>
              <td>{{ req.system_name || req.system_title || '—' }}</td>
              <td>{{ req.access_role || '—' }}</td>
              <td>{{ formatDate(req.created_at) }}</td>
              <td><span :class="['rr-badge', badgeClass(req.status)]">{{ statusLabel(req.status) }}</span></td>
              <td>
                <span v-if="req.status === 'pending' && req.inbox_holder_name" class="rr-inbox-holder">
                  <span class="rr-inbox-step">{{ req.inbox_step_label }}</span>
                  <span class="rr-inbox-name">{{ req.inbox_holder_name }}</span>
                </span>
                <span v-else-if="req.status === 'pending'" class="rr-inbox-unknown">نامشخص</span>
                <span v-else class="rr-inbox-done">—</span>
              </td>
              <td>
                <button class="rr-btn rr-btn-sm" @click="showDetail(req)">🔍 جزییات</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ── مودال جزییات ── -->
    <div v-if="detail" class="rr-overlay" @click.self="closeDetail">
      <div class="rr-modal">
        <div class="rr-modal-header">
          <span class="rr-modal-title">جزییات درخواست #{{ detail.id }}</span>
          <button class="rr-close-btn" @click="closeDetail">✕</button>
        </div>

        <div v-if="detailLoading" class="rr-modal-state"><div class="rr-spinner"></div> در حال بارگذاری...</div>
        <div v-else-if="detailError" class="rr-modal-state rr-error">⚠ {{ detailError }}</div>
        <template v-else-if="detailData">

          <div class="rr-detail-grid">
            <div class="rr-detail-section">
              <div class="rr-section-title">اطلاعات درخواست</div>
              <div class="rr-field"><span class="rr-field-label">شماره نامه:</span><span>{{ detailData.letter_number || '—' }}</span></div>
              <div class="rr-field"><span class="rr-field-label">موضوع:</span><span>{{ subjectLabel(detailData.subject) }}</span></div>
              <div class="rr-field"><span class="rr-field-label">سامانه:</span><span>{{ detailData.system_name || detailData.system_title || '—' }}</span></div>
              <div class="rr-field"><span class="rr-field-label">نقش:</span><span>{{ detailData.access_role || '—' }}</span></div>
              <div class="rr-field"><span class="rr-field-label">سطح دسترسی:</span><span>{{ accessLabel(detailData.access_level) }}</span></div>
              <div class="rr-field"><span class="rr-field-label">سطح طبقه‌بندی:</span><span>{{ classLabel(detailData.classification_level) }}</span></div>
              <div class="rr-field"><span class="rr-field-label">محدوده:</span><span>{{ zoneLabel(detailData.access_zone) }}</span></div>
              <div class="rr-field"><span class="rr-field-label">وضعیت:</span>
                <span :class="['rr-badge', badgeClass(detailData.status)]">{{ statusLabel(detailData.status) }}</span>
              </div>
            </div>
            <div class="rr-detail-section">
              <div class="rr-section-title">اطلاعات درخواست‌دهنده</div>
              <div class="rr-field"><span class="rr-field-label">نام:</span><span>{{ detailData.requester_full_name || '—' }}</span></div>
              <div class="rr-field"><span class="rr-field-label">کد ملی:</span><span>{{ detailData.requester_national_code || '—' }}</span></div>
              <div class="rr-field"><span class="rr-field-label">سمت:</span><span>{{ detailData.requester_position || '—' }}</span></div>
              <div class="rr-field"><span class="rr-field-label">استان:</span><span>{{ detailData.requester_province || '—' }}</span></div>
              <div class="rr-field"><span class="rr-field-label">منطقه:</span><span>{{ detailData.requester_region || '—' }}</span></div>
            </div>
          </div>

          <div class="rr-detail-section" v-if="detailData.manager_national_code">
            <div class="rr-section-title">مدیر بالادستی</div>
            <div class="rr-field"><span class="rr-field-label">نام:</span><span>{{ detailData.manager_full_name || '—' }}</span></div>
            <div class="rr-field"><span class="rr-field-label">کد ملی:</span><span>{{ detailData.manager_national_code }}</span></div>
          </div>

          <!-- وضعیت جاری در کارتابل -->
          <div v-if="detailData.status === 'pending'" class="rr-inbox-box">
            <span class="rr-inbox-icon">📬</span>
            <div>
              <div class="rr-inbox-box-label">{{ detail.inbox_step_label || 'در انتظار بررسی' }}</div>
              <div class="rr-inbox-box-name">{{ detail.inbox_holder_name || '—' }}</div>
            </div>
          </div>

          <!-- تاریخچه اقدامات -->
          <div class="rr-detail-section" v-if="detailHistory && detailHistory.length">
            <div class="rr-section-title">تاریخچه اقدامات</div>
            <div class="rr-history-list">
              <div v-for="(h, i) in detailHistory" :key="i" class="rr-history-item">
                <span :class="['rr-h-action', 'rr-action-' + h.action]">{{ actionLabel(h.action) }}</span>
                <div class="rr-h-info">
                  <span class="rr-h-who">{{ h.approver_name }}</span>
                  <span class="rr-h-role">({{ h.role_name }})</span>
                  <span class="rr-h-date">{{ formatDate(h.created_at) }}</span>
                </div>
                <div v-if="h.comment" class="rr-h-comment">{{ h.comment }}</div>
              </div>
            </div>
          </div>
          <div v-else-if="detailHistory" class="rr-detail-section">
            <div class="rr-section-title">تاریخچه اقدامات</div>
            <p class="rr-no-history">هنوز اقدامی ثبت نشده است.</p>
          </div>

        </template>
      </div>
    </div>

  </div>
</template>

<script>
import { mapGetters } from 'vuex'
import axios from 'axios'
import { apiHerasatUrl } from '@/constants/config'

const STATUS_MAP = {
  pending:  { l: 'در انتظار بررسی', c: 'pending' },
  approved: { l: 'تأیید شده',       c: 'approved' },
  rejected: { l: 'رد شده',          c: 'rejected' },
  returned: { l: 'بازگردانده شده',  c: 'returned' },
}
const ACTION_MAP  = { approved: 'تأیید', rejected: 'رد', returned: 'بازگشت' }
const ACCESS_MAP  = { user: 'کاربر سیستم', admin: 'مدیر سیستم' }
const CLASS_MAP   = { normal: 'عادی', confidential: 'محرمانه', topSecret: 'خیلی‌محرمانه' }
const ZONE_MAP    = { region: 'منطقه', province: 'استان', headquarter: 'ستاد' }
const SUBJECT_MAP = { software: 'سامانه نرم‌افزاری', hardware: 'تجهیزات سخت‌افزاری' }

function toJalali(dateStr) {
  if (!dateStr) return '—'
  const d = new Date(dateStr)
  if (isNaN(d)) return dateStr.substring(0, 10)
  const gy = d.getFullYear(), gm = d.getMonth() + 1, gd = d.getDate()
  const g_d = [31, 28 + ((gy % 4 === 0 && gy % 100 !== 0) || gy % 400 === 0 ? 1 : 0), 31, 30, 31, 30, 31, 31, 30, 31, 30, 31]
  let g_day_no = 365 * (gy - 1600) + Math.floor((gy - 1600 + 3) / 4) - Math.floor((gy - 1600 + 99) / 100) + Math.floor((gy - 1600 + 399) / 400)
  for (let i = 0; i < gm - 1; i++) g_day_no += g_d[i]
  g_day_no += gd - 1
  let j_day_no = g_day_no - 79
  const j_np = Math.floor(j_day_no / 12053); j_day_no %= 12053
  let jy = 979 + 33 * j_np + 4 * Math.floor(j_day_no / 1461)
  j_day_no %= 1461
  if (j_day_no >= 366) { jy += Math.floor((j_day_no - 1) / 365); j_day_no = (j_day_no - 1) % 365 }
  const j_d = [31, 31, 31, 31, 31, 31, 30, 30, 30, 30, 30, 29]
  let ji = 0
  for (; ji < 11 && j_day_no >= j_d[ji]; ji++) j_day_no -= j_d[ji]
  return `${jy}/${String(ji + 1).padStart(2, '0')}/${String(j_day_no + 1).padStart(2, '0')}`
}

export default {
  name: 'RequestReports',
  data() {
    return {
      search:        '',
      filterStatus:  '',
      statuses:      Object.entries(STATUS_MAP).map(([v, { l }]) => ({ v, l })),
      detail:        null,
      detailData:    null,
      detailHistory: null,
      detailLoading: false,
      detailError:   null,
    }
  },
  computed: {
    ...mapGetters({ list: 'admin/requests', loading: 'admin/loading', error: 'admin/error' }),
    filtered() {
      let r = this.list
      if (this.filterStatus) r = r.filter(x => x.status === this.filterStatus)
      if (this.search) {
        const q = this.search.toLowerCase()
        r = r.filter(x =>
          (x.user_full_name || x.requester_full_name || '').toLowerCase().includes(q) ||
          (x.requester_national_code || '').includes(q) ||
          (x.system_name || x.system_title || '').toLowerCase().includes(q)
        )
      }
      return r
    },
    summaryCards() {
      const all = this.list
      return [
        { label: 'کل درخواست‌ها', value: all.length },
        { label: 'در انتظار',     value: all.filter(x => x.status === 'pending').length },
        { label: 'تأیید شده',     value: all.filter(x => x.status === 'approved').length },
        { label: 'رد شده',        value: all.filter(x => x.status === 'rejected').length },
      ]
    },
  },
  methods: {
    load() { this.$store.dispatch('admin/fetchRequests') },
    statusLabel(s)  { return STATUS_MAP[s]?.l   || s || '—' },
    badgeClass(s)   { return 'rr-badge-' + (STATUS_MAP[s]?.c || 'default') },
    actionLabel(a)  { return ACTION_MAP[a]      || a || '—' },
    accessLabel(a)  { return ACCESS_MAP[a]      || a || '—' },
    classLabel(c)   { return CLASS_MAP[c]       || c || '—' },
    zoneLabel(z)    { return ZONE_MAP[z]        || z || '—' },
    subjectLabel(s) { return SUBJECT_MAP[s]     || s || '—' },
    formatDate(d)   { return toJalali(d) },

    async showDetail(req) {
      this.detail        = req
      this.detailData    = null
      this.detailHistory = null
      this.detailError   = null
      this.detailLoading = true
      try {
        const res = await axios.get(`${apiHerasatUrl}/Admin/GetRequestDetail?id=${req.id}`)
        this.detailData    = res.data.data
        this.detailHistory = res.data.history
      } catch (e) {
        this.detailError = 'خطا در دریافت جزییات'
      } finally {
        this.detailLoading = false
      }
    },
    closeDetail() {
      this.detail     = null
      this.detailData = null
    },
  },
  created() { this.load() },
}
</script>

<style scoped>
.rr-filters { display:flex; gap:10px; margin-bottom:16px; flex-wrap:wrap; }
.rr-input  { flex:1; min-width:200px; padding:8px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px; }
.rr-select { padding:8px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px; min-width:160px; }

.rr-stats { display:grid; grid-template-columns:repeat(auto-fit,minmax(140px,1fr)); gap:12px; margin-bottom:20px; }
.rr-stat-card { background:#fff; border-radius:12px; padding:20px 16px; text-align:center; box-shadow:0 1px 4px rgba(0,0,0,.06); }
.rr-stat-num  { font-size:28px; font-weight:700; color:#1a2236; }
.rr-stat-label{ font-size:13px; color:#6b7280; margin-top:4px; }

.rr-card { background:#fff; border-radius:12px; box-shadow:0 1px 4px rgba(0,0,0,.06); overflow:hidden; }
.rr-state { padding:40px; text-align:center; color:#6b7280; display:flex; align-items:center; justify-content:center; gap:10px; }
.rr-error { color:#dc2626; }
.rr-spinner { width:20px; height:20px; border:3px solid #e5e7eb; border-top-color:#4a90d9; border-radius:50%; animation:spin .8s linear infinite; }
@keyframes spin { to { transform:rotate(360deg) } }

.rr-table-wrap { overflow-x:auto; }
.rr-table { width:100%; border-collapse:collapse; font-size:14px; }
.rr-table th { background:#f8fafc; padding:12px 16px; text-align:right; font-weight:600; color:#374151; border-bottom:1px solid #e5e7eb; white-space:nowrap; }
.rr-table td { padding:10px 16px; border-bottom:1px solid #f3f4f6; color:#4b5563; vertical-align:middle; }
.rr-table tr:last-child td { border-bottom:none; }
.rr-table tr:hover td { background:#f9fafb; }

.rr-inbox-holder { display:flex; flex-direction:column; gap:2px; }
.rr-inbox-step   { font-size:11px; color:#9ca3af; }
.rr-inbox-name   { font-size:13px; color:#1a2236; font-weight:600; }
.rr-inbox-unknown{ font-size:12px; color:#d97706; }
.rr-inbox-done   { color:#d1d5db; }

.rr-badge { padding:3px 10px; border-radius:20px; font-size:12px; font-weight:600; }
.rr-badge-approved { background:#d1fae5; color:#065f46; }
.rr-badge-rejected { background:#fee2e2; color:#991b1b; }
.rr-badge-pending  { background:#fef3c7; color:#92400e; }
.rr-badge-returned { background:#ede9fe; color:#5b21b6; }
.rr-badge-default  { background:#f3f4f6; color:#6b7280; }

.rr-btn { padding:6px 14px; border:1px solid #d1d5db; border-radius:8px; background:#fff; font-size:13px; cursor:pointer; transition:background .2s; }
.rr-btn:hover { background:#f3f4f6; }
.rr-btn-primary { background:#4a90d9; color:#fff; border-color:#4a90d9; }
.rr-btn-primary:hover { background:#357abd; }
.rr-btn-sm { padding:4px 10px; font-size:12px; }

/* ── مودال ── */
.rr-overlay { position:fixed; inset:0; background:rgba(0,0,0,.45); display:flex; align-items:center; justify-content:center; z-index:999; padding:16px; }
.rr-modal { background:#fff; border-radius:14px; width:100%; max-width:720px; max-height:90vh; overflow-y:auto; display:flex; flex-direction:column; }
.rr-modal-header { display:flex; align-items:center; justify-content:space-between; padding:20px 24px 16px; border-bottom:1px solid #e5e7eb; position:sticky; top:0; background:#fff; z-index:1; }
.rr-modal-title { font-size:16px; font-weight:700; color:#1a2236; }
.rr-close-btn { background:none; border:none; font-size:18px; cursor:pointer; color:#9ca3af; padding:4px 8px; border-radius:6px; }
.rr-close-btn:hover { background:#f3f4f6; color:#374151; }
.rr-modal-state { padding:40px; text-align:center; color:#6b7280; display:flex; align-items:center; justify-content:center; gap:10px; }

.rr-detail-grid { display:grid; grid-template-columns:1fr 1fr; gap:0; padding:0 24px; }
@media (max-width:540px) { .rr-detail-grid { grid-template-columns:1fr; } }

.rr-detail-section { padding:16px 0; border-bottom:1px solid #f3f4f6; }
.rr-detail-grid > .rr-detail-section { padding:16px 12px; }
.rr-section-title { font-size:13px; font-weight:700; color:#4a90d9; margin-bottom:10px; text-transform:uppercase; letter-spacing:.5px; }
.rr-field { display:flex; gap:8px; margin-bottom:6px; font-size:13px; flex-wrap:wrap; }
.rr-field-label { color:#9ca3af; min-width:100px; flex-shrink:0; }

.rr-inbox-box { display:flex; align-items:center; gap:14px; background:#fffbeb; border:1px solid #fde68a; border-radius:10px; padding:14px 20px; margin:0 24px 16px; }
.rr-inbox-icon { font-size:24px; }
.rr-inbox-box-label { font-size:12px; color:#92400e; margin-bottom:2px; }
.rr-inbox-box-name  { font-size:15px; font-weight:700; color:#78350f; }

.rr-history-list { display:flex; flex-direction:column; gap:8px; padding:0 24px; }
.rr-history-item { background:#f9fafb; border-radius:8px; padding:12px 14px; }
.rr-detail-section:last-child { margin:0 0 8px; }
.rr-detail-section .rr-section-title { padding:0 24px; }

.rr-h-action { display:inline-block; padding:2px 10px; border-radius:20px; font-size:12px; font-weight:600; margin-bottom:4px; }
.rr-action-approved { background:#d1fae5; color:#065f46; }
.rr-action-rejected { background:#fee2e2; color:#991b1b; }
.rr-action-returned { background:#ede9fe; color:#5b21b6; }
.rr-h-info { display:flex; gap:8px; font-size:13px; color:#4b5563; flex-wrap:wrap; align-items:center; }
.rr-h-who  { font-weight:600; color:#1a2236; }
.rr-h-role { color:#9ca3af; }
.rr-h-date { color:#9ca3af; margin-right:auto; }
.rr-h-comment { margin-top:6px; font-size:13px; color:#6b7280; border-right:3px solid #e5e7eb; padding-right:10px; }
.rr-no-history { font-size:13px; color:#9ca3af; padding:0 24px; }
</style>
