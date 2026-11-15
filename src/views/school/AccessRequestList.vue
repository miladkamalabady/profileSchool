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
          <button class="hs-new-btn" @click="$router.push({ name: 'accessRequestForm' })">
            + درخواست جدید
          </button>
        </div>
      </header>

      <!-- ===== کارت کاربر ===== -->
      <div v-if="currentUser" class="hs-user-card">
        <div class="hs-avatar">{{ userInitials }}</div>
        <div class="hs-user-info">
          <div class="hs-user-name">{{ currentUser.fullName }}</div>
          <div class="hs-user-meta">
            <span>کد ملی: {{ currentUser.nationalCode }}</span>
            <span v-if="currentUser.position"> · {{ currentUser.position }}</span>
          </div>
        </div>
        <div class="hs-roles">
          <span v-for="role in userRoles" :key="role" class="hs-role-chip">{{ role }}</span>
        </div>
      </div>

      <!-- ===== کارت محتوا ===== -->
      <div class="hs-card">

        <!-- تب‌ها -->
        <div class="hs-tabs">
          <button :class="['hs-tab', { active: activeTab === 'mine' }]" @click="activeTab = 'mine'">
            درخواست‌های من
            <span class="hs-badge">{{ pendingMine.length }}</span>
          </button>
          <button :class="['hs-tab', { active: activeTab === 'completed' }]" @click="activeTab = 'completed'">
            بایگانی درخواست‌های من
            <span class="hs-badge">{{ completedMine.length }}</span>
          </button>
          <button :class="['hs-tab', { active: activeTab === 'inbox' }]" @click="activeTab = 'inbox'">
            کارتابل
            <span :class="['hs-badge', pendingInbox.length > 0 ? 'hot' : '']">{{ pendingInbox.length }}</span>
          </button>
          <button
            v-if="archiveRequests.length > 0"
            :class="['hs-tab', { active: activeTab === 'archive' }]"
            @click="activeTab = 'archive'"
          >
            آرشیو اقدامات
            <span class="hs-badge">{{ archiveRequests.length }}</span>
          </button>
        </div>

        <!-- بارگذاری / خطا -->
        <div v-if="loading" class="hs-state">
          <div class="hs-spinner"></div>
          <p>در حال بارگذاری...</p>
        </div>
        <div v-else-if="error" class="hs-state hs-error">⚠ {{ error }}</div>

        <!-- درخواست‌های من -->
        <div v-else-if="activeTab === 'mine'" class="hs-tab-body">
          <div v-if="pendingMine.length === 0" class="hs-state">
            <div class="hs-empty-icon">📭</div>
            <p>درخواستی ثبت نشده است.</p>
          </div>
          <div v-else class="hs-table-wrap">
            <table class="hs-table">
              <thead>
                <tr>
                  <th>شماره</th>
                  <th>عنوان سامانه</th>
                  <th>حوزه</th>
                  <th>تاریخ</th>
                  <th>پیشرفت</th>
                  <th>عملیات</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="req in pendingMine" :key="req.id">
                  <td><span class="hs-num">{{ req.letterNumber || req.id }}</span></td>
                  <td>{{ req.systemTitle }}</td>
                  <td><span class="hs-zone-tag">{{ zoneLabel(req.accessZone) }}</span></td>
                  <td class="hs-date">{{ req.date }}</td>
                  <td class="hs-wizard-td"><mini-wizard :req="req" /></td>
                  <td><button class="hs-view-btn" @click="viewRequest(req.id)">مشاهده</button></td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- درخواست‌های نهایی خود کاربر؛ مستقل از آرشیو اقدامات تأییدکنندگان -->
        <div v-else-if="activeTab === 'completed'" class="hs-tab-body">
          <div v-if="completedMine.length === 0" class="hs-state">
            <div class="hs-empty-icon">🗄</div>
            <p>درخواست تأیید نهایی یا ردشده‌ای ندارید.</p>
          </div>
          <div v-else class="hs-table-wrap">
            <table class="hs-table">
              <thead><tr>
                <th>شماره</th><th>عنوان سامانه</th><th>حوزه</th><th>تاریخ</th><th>وضعیت نهایی</th><th>عملیات</th>
              </tr></thead>
              <tbody>
                <tr v-for="req in completedMine" :key="req.id">
                  <td><span class="hs-num">{{ req.letterNumber || req.id }}</span></td>
                  <td>{{ req.systemTitle }}</td>
                  <td><span class="hs-zone-tag">{{ zoneLabel(req.accessZone) }}</span></td>
                  <td class="hs-date">{{ req.date }}</td>
                  <td><span :class="['hs-status-chip', req.status]">{{ statusLabel(req.status) }}</span></td>
                  <td><button class="hs-view-btn" @click="viewRequest(req.id)">مشاهده</button></td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- کارتابل -->
        <div v-else-if="activeTab === 'inbox'" class="hs-tab-body">
          <div v-if="inboxRequests.length === 0" class="hs-state">
            <div class="hs-empty-icon">📪</div>
            <p>درخواستی در کارتابل وجود ندارد.</p>
          </div>
          <div v-else class="hs-table-wrap">
            <table class="hs-table">
              <thead>
                <tr>
                  <th>شماره</th>
                  <th>درخواست‌کننده</th>
                  <th>سامانه</th>
                  <th>حوزه</th>
                  <th>تاریخ</th>
                  <th>پیشرفت</th>
                  <th>عملیات</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="req in inboxRequests" :key="req.id">
                  <td><span class="hs-num">{{ req.letterNumber || req.id }}</span></td>
                  <td>{{ req.fullName }}</td>
                  <td>{{ req.systemTitle }}</td>
                  <td><span class="hs-zone-tag">{{ zoneLabel(req.accessZone) }}</span></td>
                  <td class="hs-date">{{ req.date }}</td>
                  <td class="hs-wizard-td"><mini-wizard :req="req" /></td>
                  <td><button class="hs-view-btn" @click="viewRequest(req.id)">بررسی</button></td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- آرشیو -->
        <div v-else-if="activeTab === 'archive'" class="hs-tab-body">
          <div v-if="archiveRequests.length === 0" class="hs-state">
            <div class="hs-empty-icon">🗄</div>
            <p>اقدامی در آرشیو وجود ندارد.</p>
          </div>
          <div v-else class="hs-table-wrap">
            <table class="hs-table">
              <thead>
                <tr>
                  <th>شماره</th>
                  <th>درخواست‌کننده</th>
                  <th>سامانه</th>
                  <th>نقش من</th>
                  <th>اقدام من</th>
                  <th>تاریخ اقدام</th>
                  <th>وضعیت</th>
                  <th>عملیات</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="req in archiveRequests" :key="req.id + '_' + req.actedAt + '_' + req.myAction">
                  <td><span class="hs-num">{{ req.letterNumber || req.id }}</span></td>
                  <td>{{ req.fullName }}</td>
                  <td>{{ req.systemTitle }}</td>
                  <td><span class="hs-role-tag">{{ req.myRole }}</span></td>
                  <td><span :class="['hs-action-chip', req.myAction]">{{ actionLabel(req.myAction) }}</span></td>
                  <td class="hs-date">{{ req.actedAt }}</td>
                  <td><span :class="['hs-status-chip', req.status]">{{ statusLabel(req.status) }}</span></td>
                  <td><button class="hs-view-btn" @click="viewRequest(req.id)">مشاهده</button></td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

      </div>
    </div>
  </div>
</template>

<script>
import { mapGetters } from 'vuex'
import axios from 'axios'
import { apiHerasatUrl } from '@/constants/config'
import MiniWizard from './MiniWizard.vue'

export default {
  name: 'AccessRequestList',
  components: { MiniWizard },
  data() {
    return {
      darkMode: false,
      activeTab: 'mine',
      myRequests: [],
      inboxRequests: [],
      archiveRequests: [],
      loading: false,
      error: '',
    }
  },
  computed: {
    ...mapGetters(['currentUser']),
    nationalCode() {
      const u = this.currentUser || {}
      return u.nationalCode || u.national_code || ''
    },
    userInitials() {
      const name = this.currentUser?.fullName || ''
      const parts = name.trim().split(' ')
      return parts.length >= 2 ? parts[0][0] + parts[1][0] : name.slice(0, 2)
    },
    pendingMine() {
      return this.myRequests.filter(r => !['approved', 'rejected'].includes(r.status))
    },
    completedMine() {
      return this.myRequests.filter(r => ['approved', 'rejected'].includes(r.status))
    },
    pendingInbox() {
      return this.inboxRequests.filter(r => r.status === 'pending')
    },
    userRoles() {
      if (!this.inboxRequests.length) return []
      const roles = new Set()
      this.inboxRequests.forEach(r => {
        if (r.currentStep === 0) roles.add('مدیر مستقیم')
        if (r.currentStep === 1) roles.add('مدیر پروژه')
        if (r.currentStep === 2) roles.add('مسئول حراست')
      })
      return [...roles]
    },
  },
  mounted() {
    this.darkMode = localStorage.getItem('hs-dark') === '1'
  },
  watch: {
    currentUser: {
      immediate: true,
      handler(val) {
        if (val) this.loadAll()
      },
    },
  },
  methods: {
    toggleDark() {
      this.darkMode = !this.darkMode
      localStorage.setItem('hs-dark', this.darkMode ? '1' : '0')
    },
    async loadAll() {
      this.loading = true
      this.error = ''
      try {
        const [mine, inbox, archive] = await Promise.all([
          axios.get(`${apiHerasatUrl}/AccessRequest/GetList`),
          axios.get(`${apiHerasatUrl}/AccessRequest/GetInbox`),
          axios.get(`${apiHerasatUrl}/AccessRequest/GetArchive`),
        ])
        this.myRequests      = (mine.data?.data    || []).map(this.normalizeRow)
        this.inboxRequests   = (inbox.data?.data   || []).map(this.normalizeRow)
        this.archiveRequests = (archive.data?.data || []).map(this.normalizeArchiveRow)
        if (this.inboxRequests.length > 0) this.activeTab = 'inbox'
      } catch {
        this.error = 'خطا در دریافت اطلاعات از سرور'
      } finally {
        this.loading = false
      }
    },
    normalizeRow(r) {
      return {
        id:           r.id,
        letterNumber: r.letter_number,
        systemTitle:  r.system_title,
        accessZone:   r.access_zone,
        date:         r.letter_date || r.created_at?.slice(0, 10) || '',
        status:       r.status,
        currentStep:  Number(r.current_step),
        fullName:     r.requester_full_name || '',
      }
    },
    normalizeArchiveRow(r) {
      return {
        id:           r.id,
        letterNumber: r.letter_number,
        systemTitle:  r.system_title,
        accessZone:   r.access_zone,
        status:       r.status,
        currentStep:  Number(r.current_step),
        fullName:     r.requester_full_name || '',
        myAction:     r.my_action || '',
        myRole:       r.my_role   || '',
        actedAt:      r.acted_at  ? r.acted_at.slice(0, 10) : '',
      }
    },
    actionLabel(action) {
      const map = { approved: 'تأیید', rejected: 'رد', returned: 'بازگشت' }
      return map[action] || action
    },
    statusLabel(status) {
      const map = {
        pending:   'در انتظار',
        approved:  'تأیید شده',
        rejected:  'رد شده',
        returned:  'بازگشت داده شده',
        cancelled: 'لغو شده',
      }
      return map[status] || status
    },
    viewRequest(id) {
      this.$router.push({ name: 'accessRequestReview', params: { id } })
    },
    zoneLabel(zone) {
      const map = { region: 'منطقه', province: 'استان', headquarter: 'ستاد' }
      return map[zone] || zone
    },
  },
}
</script>

<style scoped>
/* ===== CSS Variables ===== */
.hs-shell {
  --bg:          #eef2f7;
  --card:        #ffffff;
  --header-a:    #1a237e;
  --header-b:    #283593;
  --primary:     #1565c0;
  --primary-h:   #0d47a1;
  --accent:      #2196f3;
  --text:        #1a1a2e;
  --text-2:      #475569;
  --text-3:      #94a3b8;
  --border:      #e2e8f0;
  --th-bg:       #f1f5f9;
  --row-h:       #f0f7ff;
  --shadow:      0 4px 24px rgba(0,0,0,0.08);
  --shadow-sm:   0 1px 4px rgba(0,0,0,0.06);
  --radius:      12px;
  --radius-sm:   8px;
  font-family: 'IRANSans', 'Tahoma', sans-serif;
  min-height: 100vh;
  background: var(--bg);
  padding: 24px 16px;
  transition: background 0.3s;
}

/* Dark mode overrides */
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
  --row-h:     #1a2d42;
  --shadow:    0 4px 24px rgba(0,0,0,0.35);
  --shadow-sm: 0 1px 4px rgba(0,0,0,0.25);
}

.hs-container {
  max-width: 1000px;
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
  color: #fff;
  font-size: 16px;
  cursor: pointer;
  display: flex; align-items: center; justify-content: center;
  transition: background 0.2s;
}
.hs-dark-toggle:hover { background: rgba(255,255,255,0.25); }
.hs-new-btn {
  background: rgba(255,255,255,0.18);
  border: 1px solid rgba(255,255,255,0.4);
  color: #fff;
  padding: 8px 18px;
  border-radius: 8px;
  font-size: 13px;
  font-family: inherit;
  cursor: pointer;
  font-weight: bold;
  transition: background 0.2s;
}
.hs-new-btn:hover { background: rgba(255,255,255,0.28); }

/* ===== User Card ===== */
.hs-user-card {
  background: var(--card);
  border-radius: var(--radius);
  padding: 14px 18px;
  display: flex;
  align-items: center;
  gap: 14px;
  box-shadow: var(--shadow-sm);
  border: 1px solid var(--border);
  flex-wrap: wrap;
}
.hs-avatar {
  width: 46px; height: 46px;
  border-radius: 50%;
  background: linear-gradient(135deg, var(--primary), var(--accent));
  color: #fff;
  font-size: 16px;
  font-weight: bold;
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0;
}
.hs-user-info { flex: 1; min-width: 0; }
.hs-user-name {
  font-size: 14px;
  font-weight: bold;
  color: var(--text);
}
.hs-user-meta {
  font-size: 12px;
  color: var(--text-2);
  margin-top: 3px;
}
.hs-roles { display: flex; gap: 6px; flex-wrap: wrap; }
.hs-role-chip {
  background: var(--primary);
  color: #fff;
  font-size: 11px;
  padding: 3px 12px;
  border-radius: 20px;
  font-weight: bold;
}

/* ===== Content Card ===== */
.hs-card {
  background: var(--card);
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  border: 1px solid var(--border);
  overflow: hidden;
}

/* ===== Tabs ===== */
.hs-tabs {
  display: flex;
  border-bottom: 1px solid var(--border);
  background: var(--th-bg);
  padding: 0 8px;
  gap: 4px;
}
.hs-tab {
  padding: 12px 20px;
  font-size: 13px;
  font-family: inherit;
  border: none;
  background: transparent;
  cursor: pointer;
  color: var(--text-2);
  display: flex;
  align-items: center;
  gap: 8px;
  border-bottom: 3px solid transparent;
  margin-bottom: -1px;
  transition: all 0.2s;
  font-weight: 500;
}
.hs-tab:hover { color: var(--primary); }
.hs-tab.active {
  color: var(--primary);
  font-weight: bold;
  border-bottom-color: var(--primary);
  background: var(--card);
}
.hs-badge {
  background: var(--border);
  color: var(--text-2);
  border-radius: 20px;
  padding: 1px 8px;
  font-size: 11px;
  font-weight: bold;
  min-width: 20px;
  text-align: center;
}
.hs-badge.hot { background: #f59e0b; color: #fff; }

/* ===== States ===== */
.hs-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 48px 20px;
  color: var(--text-2);
  font-size: 13px;
  gap: 12px;
}
.hs-empty-icon { font-size: 36px; }
.hs-error { color: #ef4444; }
.hs-spinner {
  width: 32px; height: 32px;
  border: 3px solid var(--border);
  border-top-color: var(--primary);
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

/* ===== Tab Body ===== */
.hs-tab-body { padding: 0; }
.hs-table-wrap { overflow-x: auto; }

/* ===== Table ===== */
.hs-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 12.5px;
  color: var(--text);
}
.hs-table th {
  background: var(--th-bg);
  color: var(--text-2);
  font-size: 11.5px;
  font-weight: 600;
  padding: 11px 14px;
  text-align: center;
  white-space: nowrap;
  border-bottom: 1px solid var(--border);
  letter-spacing: 0.02em;
}
.hs-table td {
  padding: 10px 14px;
  text-align: center;
  vertical-align: middle;
  border-bottom: 1px solid var(--border);
  color: var(--text);
  transition: background 0.15s;
}
.hs-table tbody tr:last-child td { border-bottom: none; }
.hs-table tbody tr:hover td { background: var(--row-h); }

.hs-num {
  font-size: 11px;
  font-weight: bold;
  color: var(--primary);
  background: rgba(21,101,192,0.08);
  padding: 2px 8px;
  border-radius: 6px;
}
.hs-shell.dark .hs-num { background: rgba(59,130,246,0.15); }

.hs-date { font-size: 12px; color: var(--text-2); white-space: nowrap; }
.hs-wizard-td { padding: 8px 14px !important; min-width: 150px; }

/* ===== Tags & Chips ===== */
.hs-zone-tag {
  display: inline-block;
  padding: 2px 10px;
  border-radius: 20px;
  font-size: 11px;
  font-weight: bold;
  background: rgba(33,150,243,0.1);
  color: #1565c0;
}
.hs-shell.dark .hs-zone-tag { background: rgba(96,165,250,0.15); color: #60a5fa; }

.hs-role-tag {
  display: inline-block;
  padding: 2px 10px;
  border-radius: 20px;
  font-size: 11px;
  font-weight: bold;
  background: rgba(107,114,128,0.1);
  color: var(--text-2);
}

.hs-status-chip, .hs-action-chip {
  display: inline-block;
  padding: 3px 10px;
  border-radius: 20px;
  font-size: 11px;
  font-weight: bold;
}
.hs-status-chip.pending   { background: #fef3c7; color: #92400e; }
.hs-status-chip.approved  { background: #d1fae5; color: #065f46; }
.hs-status-chip.rejected  { background: #fee2e2; color: #991b1b; }
.hs-status-chip.returned  { background: #f3f4f6; color: #374151; }
.hs-status-chip.cancelled { background: #fce7f3; color: #9d174d; }

.hs-action-chip.approved { background: #d1fae5; color: #065f46; }
.hs-action-chip.rejected { background: #fee2e2; color: #991b1b; }
.hs-action-chip.returned { background: #fef3c7; color: #92400e; }

.hs-shell.dark .hs-status-chip.pending   { background: rgba(251,191,36,0.15);  color: #fbbf24; }
.hs-shell.dark .hs-status-chip.approved  { background: rgba(16,185,129,0.15);  color: #34d399; }
.hs-shell.dark .hs-status-chip.rejected  { background: rgba(239,68,68,0.15);   color: #f87171; }
.hs-shell.dark .hs-status-chip.returned  { background: rgba(107,114,128,0.15); color: #9ca3af; }
.hs-shell.dark .hs-status-chip.cancelled { background: rgba(236,72,153,0.15);  color: #f472b6; }
.hs-shell.dark .hs-action-chip.approved  { background: rgba(16,185,129,0.15);  color: #34d399; }
.hs-shell.dark .hs-action-chip.rejected  { background: rgba(239,68,68,0.15);   color: #f87171; }
.hs-shell.dark .hs-action-chip.returned  { background: rgba(251,191,36,0.15);  color: #fbbf24; }

/* ===== دکمه مشاهده ===== */
.hs-view-btn {
  background: var(--primary);
  color: #fff;
  border: none;
  padding: 5px 16px;
  font-size: 12px;
  font-family: inherit;
  border-radius: 6px;
  cursor: pointer;
  font-weight: 500;
  transition: background 0.2s, transform 0.1s;
  white-space: nowrap;
}
.hs-view-btn:hover {
  background: var(--primary-h);
  transform: translateY(-1px);
}

/* MiniWizard dark mode via deep */
.hs-shell.dark /deep/ .mw-idle     { background: #334155; color: #94a3b8; }
.hs-shell.dark /deep/ .mw-line     { background: #334155; }
.hs-shell.dark /deep/ .mw-label    { color: #94a3b8; }
.hs-shell.dark /deep/ .mw-cancelled { background: #374151; color: #9ca3af; }
.hs-shell.dark /deep/ .mw-returned  { background: rgba(251,191,36,0.15); color: #fbbf24; }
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
