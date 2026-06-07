<template>
  <div>
    <div class="um-filters">
      <input v-model="search" class="um-input" placeholder="جستجو (نام، کد ملی)..." />
      <button class="um-btn um-btn-primary" @click="load">🔄 به‌روزرسانی</button>
    </div>

    <div class="um-card">
      <div v-if="loading" class="um-state"><div class="um-spinner"></div> در حال بارگذاری...</div>
      <div v-else-if="error" class="um-state um-error">⚠ {{ error }}</div>
      <div v-else-if="filtered.length === 0" class="um-state">کاربری یافت نشد.</div>
      <div v-else class="um-table-wrap">
        <table class="um-table">
          <thead>
            <tr>
              <th>#</th>
              <th>نام کامل</th>
              <th>کد ملی</th>
              <th>سمت</th>
              <th>استان / منطقه</th>
              <th>نقش</th>
              <th>عملیات</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(u, i) in filtered" :key="u.id || i">
              <td>{{ i + 1 }}</td>
              <td>{{ u.full_name || '—' }}</td>
              <td>{{ u.national_code || '—' }}</td>
              <td>{{ u.position || '—' }}</td>
              <td>{{ [u.province, u.region].filter(Boolean).join(' / ') || '—' }}</td>
              <td>
                <span v-for="r in u.roles" :key="r.label + (r.system_code||'')" :class="['um-role-chip', 'um-role-' + r.type]">
                  {{ r.label }}
                </span>
              </td>
              <td>
                <button class="um-btn um-btn-sm" @click="openEdit(u)">✏ ویرایش</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ── مودال ویرایش ── -->
    <div v-if="editUser" class="um-overlay" @click.self="closeModal">
      <div class="um-modal">
        <div class="um-modal-header">
          <span class="um-modal-title">{{ editUser.full_name }}</span>
          <button class="um-close-btn" @click="closeModal">✕</button>
        </div>

        <div class="um-modal-body">
          <!-- اطلاعات -->
          <div class="um-info-row">
            <span class="um-info-label">کد ملی:</span>
            <span>{{ editUser.national_code }}</span>
          </div>
          <div class="um-info-row">
            <span class="um-info-label">سمت:</span>
            <span>{{ editUser.position || '—' }}</span>
          </div>

          <!-- ── بخش ۱: ادمین سامانه ── -->
          <div class="um-section">
            <div class="um-section-title">دسترسی ادمین</div>
            <label class="um-admin-toggle">
              <input type="checkbox" v-model="editIsAdmin" />
              <span>ادمین سامانه (دسترسی به پنل مدیریت)</span>
            </label>
            <div class="um-section-actions">
              <button class="um-btn um-btn-primary um-btn-sm" @click="saveAdminRole" :disabled="savingAdmin">
                {{ savingAdmin ? 'در حال ذخیره...' : '💾 ذخیره' }}
              </button>
            </div>
            <div v-if="adminError" class="um-error-msg">{{ adminError }}</div>
          </div>

          <!-- ── بخش ۲: مدیر پروژه ── -->
          <div class="um-section">
            <div class="um-section-title">مدیر پروژه</div>

            <div v-if="pmRoles.length === 0" class="um-empty-note">هیچ سامانه‌ای ندارد.</div>
            <div v-for="r in pmRoles" :key="r.system_code + r.zone" class="um-role-row">
              <div class="um-role-info">
                <span class="um-role-zone-badge">{{ zoneLabel(r.zone) }}</span>
                <span class="um-role-sys">{{ r.system }}</span>
              </div>
              <button class="um-btn um-btn-danger um-btn-xs" @click="removePM(r)" :disabled="r._removing">
                {{ r._removing ? '...' : '✕ حذف' }}
              </button>
            </div>

            <!-- فرم افزودن مدیر پروژه -->
            <div v-if="showAddPM" class="um-add-form">
              <select v-model="newPM.system_code" class="um-select">
                <option value="">انتخاب سامانه...</option>
                <option v-for="s in systems" :key="s.code" :value="s.code">{{ s.name }}</option>
              </select>
              <select v-model="newPM.zone_type" class="um-select">
                <option value="">انتخاب حوزه...</option>
                <option value="region">منطقه</option>
                <option value="province">استان</option>
                <option value="headquarter">ستاد</option>
              </select>
              <div class="um-add-form-actions">
                <button class="um-btn um-btn-primary um-btn-sm" @click="savePM" :disabled="savingPM">
                  {{ savingPM ? '...' : '✔ ثبت' }}
                </button>
                <button class="um-btn um-btn-sm" @click="showAddPM = false">انصراف</button>
              </div>
              <div v-if="pmError" class="um-error-msg">{{ pmError }}</div>
            </div>
            <button v-else class="um-add-btn" @click="openAddPM">+ افزودن مدیر پروژه</button>
          </div>

          <!-- ── بخش ۳: مسئول حراست ── -->
          <div class="um-section">
            <div class="um-section-title">مسئول حراست</div>

            <div v-if="soRoles.length === 0" class="um-empty-note">هیچ حوزه‌ای ندارد.</div>
            <div v-for="r in soRoles" :key="r.zone" class="um-role-row">
              <div class="um-role-info">
                <span class="um-role-zone-badge um-zone-security">{{ zoneLabel(r.zone) }}</span>
              </div>
              <button class="um-btn um-btn-danger um-btn-xs" @click="removeSO(r)" :disabled="r._removing">
                {{ r._removing ? '...' : '✕ حذف' }}
              </button>
            </div>

            <!-- فرم افزودن حراست -->
            <div v-if="showAddSO" class="um-add-form">
              <select v-model="newSO.zone_type" class="um-select">
                <option value="">انتخاب حوزه...</option>
                <option value="region">منطقه</option>
                <option value="province">استان</option>
                <option value="headquarter">ستاد</option>
              </select>
              <div class="um-add-form-actions">
                <button class="um-btn um-btn-primary um-btn-sm" @click="saveSO" :disabled="savingSO">
                  {{ savingSO ? '...' : '✔ ثبت' }}
                </button>
                <button class="um-btn um-btn-sm" @click="showAddSO = false">انصراف</button>
              </div>
              <div v-if="soError" class="um-error-msg">{{ soError }}</div>
            </div>
            <button v-else class="um-add-btn" @click="openAddSO">+ افزودن مسئول حراست</button>
          </div>

        </div><!-- /modal-body -->
      </div>
    </div>
  </div>
</template>

<script>
import { mapGetters } from 'vuex'

const ZONE_LABEL = { region: 'منطقه', province: 'استان', headquarter: 'ستاد' }

export default {
  name: 'UserManagement',
  data() {
    return {
      search:      '',
      editUser:    null,
      editIsAdmin: false,

      savingAdmin: false,
      adminError:  null,

      showAddPM: false,
      newPM:     { system_code: '', zone_type: '' },
      savingPM:  false,
      pmError:   null,

      showAddSO: false,
      newSO:     { zone_type: '' },
      savingSO:  false,
      soError:   null,
    }
  },
  computed: {
    ...mapGetters({
      list:    'admin/users',
      loading: 'admin/loading',
      error:   'admin/error',
      systems: 'admin/systems',
    }),
    filtered() {
      if (!this.search) return this.list
      const q = this.search.toLowerCase()
      return this.list.filter(u =>
        (u.full_name || '').toLowerCase().includes(q) ||
        (u.national_code || '').includes(q)
      )
    },
    pmRoles() {
      return (this.editUser?.roles || []).filter(r => r.type === 'project_manager')
    },
    soRoles() {
      return (this.editUser?.roles || []).filter(r => r.type === 'security')
    },
  },
  methods: {
    load() {
      this.$store.dispatch('admin/fetchUsers')
      this.$store.dispatch('admin/fetchSystems')
    },
    zoneLabel(z) { return ZONE_LABEL[z] || z },

    openEdit(u) {
      this.editUser    = u
      this.editIsAdmin = !!(u.is_admin)
      this.adminError  = null
      this.pmError     = null
      this.soError     = null
      this.showAddPM   = false
      this.showAddSO   = false
      this.newPM       = { system_code: '', zone_type: '' }
      this.newSO       = { zone_type: '' }
    },
    closeModal() { this.editUser = null },

    // ── ادمین ──
    async saveAdminRole() {
      this.savingAdmin = true; this.adminError = null
      try {
        await this.$store.dispatch('admin/updateUserRoles', {
          userId: this.editUser.national_code,
          roles:  this.editIsAdmin ? ['ADMIN'] : [],
        })
        this.editUser.is_admin = this.editIsAdmin
        this._syncAdminRole()
      } catch { this.adminError = 'خطا در ذخیره' }
      finally { this.savingAdmin = false }
    },
    _syncAdminRole() {
      const roles = this.editUser.roles.filter(r => r.type !== 'admin')
      if (this.editIsAdmin) roles.unshift({ type: 'admin', label: 'ادمین سامانه' })
      if (!roles.length) roles.push({ type: 'user', label: 'کاربر عادی' })
      this.$set(this.editUser, 'roles', roles)
    },

    // ── مدیر پروژه ──
    openAddPM() {
      this.newPM    = { system_code: '', zone_type: '' }
      this.pmError  = null
      this.showAddPM = true
    },
    async savePM() {
      if (!this.newPM.system_code) { this.pmError = 'سامانه را انتخاب کنید'; return }
      if (!this.newPM.zone_type)   { this.pmError = 'حوزه را انتخاب کنید'; return }
      this.savingPM = true; this.pmError = null
      try {
        await this.$store.dispatch('admin/setProjectManager', {
          national_code: this.editUser.national_code,
          system_code:   this.newPM.system_code,
          zone_type:     this.newPM.zone_type,
        })
        const sys = this.systems.find(s => s.code === this.newPM.system_code)
        const zl  = ZONE_LABEL[this.newPM.zone_type]
        const roles = this.editUser.roles.filter(r => r.type !== 'user')
        roles.push({
          type:        'project_manager',
          label:       'مدیر پروژه ' + zl,
          zone:        this.newPM.zone_type,
          system:      sys?.name || this.newPM.system_code,
          system_code: this.newPM.system_code,
        })
        this.$set(this.editUser, 'roles', roles)
        this.showAddPM = false
      } catch (e) { this.pmError = e.message || 'خطا' }
      finally { this.savingPM = false }
    },
    async removePM(role) {
      this.$set(role, '_removing', true)
      try {
        await this.$store.dispatch('admin/removeProjectManager', {
          system_code: role.system_code,
          zone_type:   role.zone,
        })
        const roles = this.editUser.roles.filter(
          r => !(r.type === 'project_manager' && r.system_code === role.system_code && r.zone === role.zone)
        )
        if (!roles.length) roles.push({ type: 'user', label: 'کاربر عادی' })
        this.$set(this.editUser, 'roles', roles)
      } catch { alert('خطا در حذف') }
      finally { this.$set(role, '_removing', false) }
    },

    // ── مسئول حراست ──
    openAddSO() {
      this.newSO    = { zone_type: '' }
      this.soError  = null
      this.showAddSO = true
    },
    async saveSO() {
      if (!this.newSO.zone_type) { this.soError = 'حوزه را انتخاب کنید'; return }
      this.savingSO = true; this.soError = null
      try {
        await this.$store.dispatch('admin/setSecurityOfficer', {
          national_code: this.editUser.national_code,
          zone_type:     this.newSO.zone_type,
        })
        const zl    = ZONE_LABEL[this.newSO.zone_type]
        const roles = this.editUser.roles.filter(r => r.type !== 'user')
        roles.push({
          type:  'security',
          label: 'مسئول حراست ' + zl,
          zone:  this.newSO.zone_type,
        })
        this.$set(this.editUser, 'roles', roles)
        this.showAddSO = false
      } catch (e) { this.soError = e.message || 'خطا' }
      finally { this.savingSO = false }
    },
    async removeSO(role) {
      this.$set(role, '_removing', true)
      try {
        await this.$store.dispatch('admin/removeSecurityOfficer', {
          national_code: this.editUser.national_code,
          zone_type:     role.zone,
        })
        const roles = this.editUser.roles.filter(
          r => !(r.type === 'security' && r.zone === role.zone)
        )
        if (!roles.length) roles.push({ type: 'user', label: 'کاربر عادی' })
        this.$set(this.editUser, 'roles', roles)
      } catch { alert('خطا در حذف') }
      finally { this.$set(role, '_removing', false) }
    },
  },
  created() { this.load() },
}
</script>

<style scoped>
.um-filters { display:flex; gap:10px; margin-bottom:16px; flex-wrap:wrap; }
.um-input { flex:1; min-width:200px; padding:8px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px; }

.um-card { background:#fff; border-radius:12px; box-shadow:0 1px 4px rgba(0,0,0,.06); overflow:hidden; }
.um-state { padding:40px; text-align:center; color:#6b7280; display:flex; align-items:center; justify-content:center; gap:10px; }
.um-error { color:#dc2626; }
.um-spinner { width:20px; height:20px; border:3px solid #e5e7eb; border-top-color:#4a90d9; border-radius:50%; animation:spin .8s linear infinite; }
@keyframes spin { to { transform:rotate(360deg) } }

.um-table-wrap { overflow-x:auto; }
.um-table { width:100%; border-collapse:collapse; font-size:14px; }
.um-table th { background:#f8fafc; padding:12px 16px; text-align:right; font-weight:600; color:#374151; border-bottom:1px solid #e5e7eb; }
.um-table td { padding:10px 16px; border-bottom:1px solid #f3f4f6; color:#4b5563; vertical-align:middle; }
.um-table tr:last-child td { border-bottom:none; }
.um-table tr:hover td { background:#f9fafb; }

.um-role-chip { display:inline-block; padding:2px 9px; border-radius:20px; font-size:12px; font-weight:600; margin-left:4px; margin-bottom:3px; }
.um-role-admin           { background:#fef3c7; color:#92400e; }
.um-role-project_manager { background:#dbeafe; color:#1e40af; }
.um-role-security        { background:#ede9fe; color:#5b21b6; }
.um-role-user            { background:#f3f4f6; color:#6b7280; }

/* ── modal ── */
.um-overlay { position:fixed; inset:0; background:rgba(0,0,0,.45); display:flex; align-items:center; justify-content:center; z-index:999; padding:16px; }
.um-modal { background:#fff; border-radius:14px; width:100%; max-width:500px; max-height:90vh; display:flex; flex-direction:column; overflow:hidden; }
.um-modal-header { display:flex; align-items:center; justify-content:space-between; padding:18px 22px 14px; border-bottom:1px solid #e5e7eb; flex-shrink:0; }
.um-modal-title { font-size:16px; font-weight:700; color:#1a2236; }
.um-close-btn { background:none; border:none; font-size:18px; cursor:pointer; color:#9ca3af; padding:4px 8px; border-radius:6px; }
.um-close-btn:hover { background:#f3f4f6; color:#374151; }
.um-modal-body { padding:16px 22px 22px; overflow-y:auto; display:flex; flex-direction:column; gap:4px; }

.um-info-row { display:flex; gap:8px; font-size:13px; margin-bottom:4px; }
.um-info-label { color:#9ca3af; min-width:70px; }

/* ── sections ── */
.um-section { border:1px solid #e5e7eb; border-radius:10px; padding:14px 16px; margin-top:12px; }
.um-section-title { font-size:12px; font-weight:700; color:#4a90d9; text-transform:uppercase; letter-spacing:.5px; margin-bottom:12px; }

.um-admin-toggle { display:flex; align-items:center; gap:10px; cursor:pointer; font-size:14px; }
.um-admin-toggle input { width:16px; height:16px; cursor:pointer; }
.um-section-actions { margin-top:12px; }

.um-empty-note { font-size:13px; color:#9ca3af; margin-bottom:8px; }

.um-role-row { display:flex; align-items:center; justify-content:space-between; background:#f9fafb; border-radius:8px; padding:8px 12px; margin-bottom:6px; }
.um-role-info { display:flex; align-items:center; gap:10px; }
.um-role-zone-badge { font-size:12px; font-weight:600; background:#dbeafe; color:#1e40af; padding:2px 9px; border-radius:20px; }
.um-zone-security { background:#ede9fe; color:#5b21b6; }
.um-role-sys { font-size:13px; color:#374151; }

.um-add-btn { margin-top:8px; background:none; border:1px dashed #d1d5db; border-radius:8px; padding:7px 14px; font-size:13px; color:#6b7280; cursor:pointer; width:100%; text-align:center; transition:border-color .2s, color .2s; }
.um-add-btn:hover { border-color:#4a90d9; color:#4a90d9; }

.um-add-form { margin-top:10px; display:flex; flex-direction:column; gap:8px; }
.um-select { padding:8px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:13px; background:#fff; }
.um-add-form-actions { display:flex; gap:8px; }

/* ── buttons ── */
.um-btn { padding:6px 14px; border:1px solid #d1d5db; border-radius:8px; background:#fff; font-size:13px; cursor:pointer; transition:background .2s; }
.um-btn:hover:not(:disabled) { background:#f3f4f6; }
.um-btn:disabled { opacity:.5; cursor:not-allowed; }
.um-btn-primary { background:#4a90d9; color:#fff; border-color:#4a90d9; }
.um-btn-primary:hover:not(:disabled) { background:#357abd; }
.um-btn-danger { background:#fee2e2; color:#991b1b; border-color:#fca5a5; }
.um-btn-danger:hover:not(:disabled) { background:#fecaca; }
.um-btn-sm { padding:5px 12px; font-size:12px; }
.um-btn-xs { padding:3px 8px; font-size:12px; }

.um-error-msg { color:#dc2626; font-size:12px; margin-top:4px; }
</style>
