<template>
  <div>
    <!-- ── نوار ابزار ── -->
    <div class="sm-toolbar">
      <input v-model="search" class="sm-input" placeholder="جستجو (نام سامانه)..." />
      <select v-model="systemFilter" class="sm-input sm-filter-input" aria-label="فیلتر سامانه">
        <option value="">همه سامانه‌ها</option>
        <option v-for="sys in list" :key="sys.code" :value="sys.code">{{ sys.name }}</option>
      </select>
      <button v-if="isSuperAdmin" class="sm-btn sm-btn-primary" @click="openAdd">+ افزودن سامانه</button>
      <button class="sm-btn" @click="load">🔄 به‌روزرسانی</button>
    </div>

    <!-- ── جدول ── -->
    <div class="sm-card">
      <div v-if="loading" class="sm-state"><div class="sm-spinner"></div> در حال بارگذاری...</div>
      <div v-else-if="error" class="sm-state sm-error">⚠ {{ error }}</div>
      <div v-else-if="filtered.length === 0" class="sm-state">سامانه‌ای یافت نشد.</div>
      <div v-else class="sm-table-wrap">
        <table class="sm-table">
          <thead>
            <tr>
              <th>#</th>
              <th>نام سامانه</th>
              <th>کد</th>
              <th>درگاه</th>
              <th>درخواست‌ها</th>
              <th>مدیر پروژه</th>
              <th>وضعیت</th>
              <th>عملیات</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(sys, i) in filtered" :key="sys.id || i">
              <td>{{ i + 1 }}</td>
              <td>{{ sys.name || '—' }}</td>
              <td><code class="sm-code">{{ sys.code || '—' }}</code></td>
              <td class="sm-gateway">{{ sys.gateway || '—' }}</td>
              <td>
                <span v-if="sys.request_count > 0" class="sm-badge sm-badge-warn">{{ sys.request_count }}</span>
                <span v-else class="sm-badge sm-badge-active">۰</span>
              </td>
              <td class="sm-project-manager">
                <div v-if="projectManagers(sys.code).length" class="sm-manager-list">
                  <span v-for="manager in projectManagers(sys.code)" :key="manager.user.national_code + manager.role.zone" class="sm-manager-chip">
                    {{ manager.user.full_name || manager.user.national_code }}
                  </span>
                </div>
                <span v-else class="sm-muted">تعیین نشده</span>
              </td>
              <td><span :class="['sm-badge', sys.is_active != 0 ? 'sm-badge-active' : 'sm-badge-inactive']">{{ sys.is_active != 0 ? 'فعال' : 'غیرفعال' }}</span></td>
              <td class="sm-actions">
                <button v-if="isSuperAdmin" class="sm-btn sm-btn-sm" @click="openEdit(sys)" title="ویرایش سامانه">✏ ویرایش</button>
                <button
                  v-if="isSuperAdmin"
                  :class="['sm-btn sm-btn-sm', sys.is_active != 0 ? 'sm-btn-deactivate' : 'sm-btn-activate']"
                  @click="toggle(sys)"
                  :disabled="togglingId === sys.id"
                  :title="sys.is_active != 0 ? 'غیرفعال کردن' : 'فعال کردن'"
                >{{ sys.is_active != 0 ? '⏸ غیرفعال' : '▶ فعال' }}</button>
                <button
                  v-if="isSuperAdmin"
                  class="sm-btn sm-btn-sm sm-btn-danger"
                  @click="confirmDelete(sys)"
                  :disabled="sys.request_count > 0"
                  :title="sys.request_count > 0 ? 'این سامانه درخواست دارد و قابل حذف نیست' : 'حذف'"
                >🗑</button>
                <button
                  v-if="canManagePM"
                  class="sm-btn sm-btn-sm sm-btn-manager"
                  @click="openManager(sys)"
                  title="تعیین مدیر پروژه"
                >👤 مدیر پروژه</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ── مودال افزودن ── -->
    <div v-if="showModal" class="sm-overlay" @click.self="closeModal">
      <div class="sm-modal">
        <div class="sm-modal-title">{{ editingId ? 'ویرایش سامانه' : 'افزودن سامانه جدید' }}</div>
        <div class="sm-form">
          <div class="sm-field">
            <label>کد سامانه *</label>
            <input v-model="form.code" class="sm-input" placeholder="مثلاً: schools (حداکثر ۲۰ کاراکتر)" maxlength="20" :disabled="!!editingId" />
          </div>
          <div class="sm-field">
            <label>نام سامانه *</label>
            <input v-model="form.name" class="sm-input" placeholder="مثلاً: سامانه مدارس" />
          </div>
          <div class="sm-field">
            <label>درگاه (URL)</label>
            <input v-model="form.gateway" class="sm-input" placeholder="مثلاً: https://schools.medu.ir" />
          </div>
        </div>
        <div class="sm-modal-actions">
          <button class="sm-btn sm-btn-primary" @click="save" :disabled="saving">
            {{ saving ? 'در حال ذخیره...' : '💾 ذخیره' }}
          </button>
          <button class="sm-btn" @click="closeModal">انصراف</button>
        </div>
        <div v-if="formError" class="sm-error-msg">{{ formError }}</div>
      </div>
    </div>

    <!-- ── مودال تعیین مدیر پروژه ── -->
    <div v-if="managerTarget" class="sm-overlay" @click.self="closeManager">
      <div class="sm-modal sm-manager-modal">
        <div class="sm-modal-title">تعیین مدیر پروژه</div>
        <p class="sm-confirm-msg">سامانه: <strong>{{ managerTarget.name }}</strong></p>

        <div class="sm-manager-assignments">
          <div class="sm-section-title">مدیران فعلی</div>
          <div v-if="projectManagers(managerTarget.code).length">
            <div
              v-for="assignment in projectManagers(managerTarget.code)"
              :key="assignment.user.national_code + assignment.role.zone + assignment.role.province_code + assignment.role.region_code"
              class="sm-manager-assignment"
            >
              <div>
                <strong>{{ assignment.user.full_name || assignment.user.national_code }}</strong>
                <span class="sm-assignment-meta">
                  {{ zoneLabel(assignment.role.zone || assignment.role.zone_type) }}
                  <template v-if="assignment.role.province_code"> - {{ assignment.role.province_code }}</template>
                  <template v-if="assignment.role.region_code"> / {{ assignment.role.region_code }}</template>
                </span>
              </div>
              <button
                class="sm-btn sm-btn-danger sm-btn-sm"
                @click="removeManager(assignment)"
                :disabled="savingManager"
              >حذف</button>
            </div>
          </div>
          <div v-else class="sm-muted">برای این سامانه مدیری تعیین نشده است.</div>
        </div>

        <div class="sm-form">
          <div class="sm-field">
            <label>مدیر پروژه *</label>
            <v-select
              v-model="managerForm.national_code"
              :options="managerCandidates"
              :reduce="reduceManager"
              :get-option-label="managerOptionLabel"
              :filter="filterManagerOptions"
              dir="rtl"
              class="sm-select2"
              placeholder="انتخاب یا جستجوی مدیر..."
              :clearable="true"
            />
          </div>
          <div class="sm-field">
            <label>حوزه فعالیت *</label>
            <select v-model="managerForm.zone_type" class="sm-input" @change="onManagerZoneChange">
              <option v-for="zone in zoneOptions" :key="zone.value" :value="zone.value">{{ zone.label }}</option>
            </select>
          </div>
          <div v-if="managerForm.zone_type !== 'headquarter'" class="sm-field">
            <label>استان *</label>
            <select v-model="managerForm.province_code" class="sm-input" @change="loadManagerRegions">
              <option value="">انتخاب استان...</option>
              <option v-for="province in provinces" :key="province.code" :value="province.code">
                {{ province.name }}
              </option>
            </select>
          </div>
          <div v-if="managerForm.zone_type === 'region'" class="sm-field">
            <label>منطقه *</label>
            <select v-model="managerForm.region_code" class="sm-input" :disabled="managerRegionsLoading || !managerForm.province_code">
              <option value="">{{ managerRegionsLoading ? 'در حال بارگذاری...' : 'انتخاب منطقه...' }}</option>
              <option v-for="region in managerRegions" :key="region.code" :value="region.code">
                {{ region.name }}
              </option>
            </select>
          </div>
        </div>

        <div v-if="managerError" class="sm-error-msg">{{ managerError }}</div>
        <div class="sm-modal-actions">
          <button class="sm-btn sm-btn-primary" @click="saveManager" :disabled="savingManager">
            {{ savingManager ? 'در حال ذخیره...' : '💾 ثبت مدیر' }}
          </button>
          <button class="sm-btn" @click="closeManager">انصراف</button>
        </div>
      </div>
    </div>

    <!-- ── مودال حذف ── -->
    <div v-if="deleteTarget" class="sm-overlay" @click.self="deleteTarget = null">
      <div class="sm-modal sm-modal-sm">
        <div class="sm-modal-title">حذف سامانه</div>
        <p class="sm-confirm-msg">آیا از حذف سامانه <strong>{{ deleteTarget.name }}</strong> اطمینان دارید؟</p>
        <div v-if="deleteError" class="sm-error-msg">{{ deleteError }}</div>
        <div class="sm-modal-actions">
          <button class="sm-btn sm-btn-danger" @click="doDelete" :disabled="saving">
            {{ saving ? 'در حال حذف...' : 'بله، حذف شود' }}
          </button>
          <button class="sm-btn" @click="deleteTarget = null">انصراف</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { mapGetters } from 'vuex'
import vSelect from 'vue-select'
import 'vue-select/dist/vue-select.css'
export default {
  name: 'SystemManagement',
  components: { vSelect },
  data() {
    return {
      search: '',
      systemFilter: '',
      managerTarget: null,
      managerError: null,
      savingManager: false,
      managerRegions: [],
      managerRegionsLoading: false,
      managerForm: { national_code: '', zone_type: 'headquarter', province_code: '', region_code: '' },
      showModal: false,
      editingId: null,
      deleteTarget: null,
      saving: false,
      formError: null,
      deleteError: null,
      togglingId: null,
      form: { code: '', name: '', gateway: '' },
    }
  },
  computed: {
    ...mapGetters({
      list: 'admin/systems',
      users: 'admin/users',
      provinces: 'admin/provinces',
      loading: 'admin/loading',
      error: 'admin/error',
      currentUser: 'currentUser',
    }),
    isSuperAdmin() { return !!(this.currentUser?.isAdmin) },
    canManagePM() { return !!(this.currentUser?.isAdmin || this.currentUser?.isAnyAdmin) },
    zoneOptions() {
      return [
        { value: 'headquarter', label: 'ستاد' },
        { value: 'province', label: 'استان' },
        { value: 'region', label: 'منطقه' },
      ]
    },
    managerCandidates() {
      return [...this.users]
        .filter(user => user.national_code)
        .sort((a, b) => (a.full_name || a.national_code).localeCompare(b.full_name || b.national_code))
    },
    filtered() {
      const q = this.search.trim().toLowerCase()
      return this.list.filter(s =>
        (!q ||
          (s.name || '').toLowerCase().includes(q) ||
          (s.code || '').toLowerCase().includes(q)) &&
        (!this.systemFilter || s.code === this.systemFilter)
      )
    },
  },
  methods: {
    load() {
      return Promise.all([
        this.$store.dispatch('admin/fetchSystems'),
        this.$store.dispatch('admin/fetchUsers'),
        this.$store.dispatch('admin/fetchProvinces'),
      ])
    },
    zoneLabel(zone) {
      return { headquarter: 'ستاد', province: 'استان', region: 'منطقه' }[zone] || zone || '—'
    },
    reduceManager(user) {
      return user?.national_code || ''
    },
    managerOptionLabel(user) {
      if (!user) return ''
      return user.full_name
        ? `${user.full_name} (${user.national_code})`
        : user.national_code
    },
    filterManagerOptions(options, search) {
      const q = String(search || '').trim().toLowerCase()
      if (!q) return options
      return options.filter(user =>
        `${user.full_name || ''} ${user.national_code || ''}`.toLowerCase().includes(q)
      )
    },
    projectManagers(systemCode) {
      const assignments = []
      this.users.forEach(user => {
        ;(user.roles || []).forEach(role => {
          if (role.type === 'project_manager' && role.system_code === systemCode) {
            assignments.push({ user, role })
          }
        })
      })
      return assignments
    },
    managerNames(systemCode) {
      return this.projectManagers(systemCode)
        .map(assignment => assignment.user.full_name || assignment.user.national_code)
        .join('، ')
    },
    openManager(system) {
      this.managerTarget = system
      this.managerError = null
      this.managerRegions = []
      this.managerForm = {
        national_code: '',
        zone_type: 'headquarter',
        province_code: '',
        region_code: '',
      }
    },
    closeManager() {
      if (this.savingManager) return
      this.managerTarget = null
      this.managerError = null
      this.managerRegions = []
    },
    onManagerZoneChange() {
      this.managerForm.province_code = ''
      this.managerForm.region_code = ''
      this.managerRegions = []
    },
    async loadManagerRegions() {
      this.managerForm.region_code = ''
      this.managerRegions = []
      if (!this.managerForm.province_code || this.managerForm.zone_type !== 'region') return
      this.managerRegionsLoading = true
      try {
        this.managerRegions = await this.$store.dispatch('admin/fetchRegions', this.managerForm.province_code)
      } catch {
        this.managerError = 'خطا در دریافت مناطق'
      } finally {
        this.managerRegionsLoading = false
      }
    },
    async saveManager() {
      if (!this.managerForm.national_code) { this.managerError = 'مدیر پروژه را انتخاب کنید'; return }
      if (this.managerForm.zone_type !== 'headquarter' && !this.managerForm.province_code) {
        this.managerError = 'استان را انتخاب کنید'; return
      }
      if (this.managerForm.zone_type === 'region' && !this.managerForm.region_code) {
        this.managerError = 'منطقه را انتخاب کنید'; return
      }

      this.savingManager = true
      this.managerError = null
      try {
        await this.$store.dispatch('admin/setProjectManager', {
          national_code: this.managerForm.national_code,
          system_code: this.managerTarget.code,
          zone_type: this.managerForm.zone_type,
          province_code: this.managerForm.province_code,
          region_code: this.managerForm.region_code,
        })
        await this.$store.dispatch('admin/fetchUsers')
        this.closeManager()
      } catch (e) {
        this.managerError = e.message || 'خطا در تعیین مدیر پروژه'
      } finally {
        this.savingManager = false
      }
    },
    async removeManager(assignment) {
      if (!window.confirm('آیا از حذف تخصیص این مدیر پروژه اطمینان دارید؟')) return
      this.savingManager = true
      this.managerError = null
      try {
        await this.$store.dispatch('admin/removeProjectManager', {
          national_code: assignment.user.national_code,
          system_code: this.managerTarget.code,
          zone_type: assignment.role.zone || assignment.role.zone_type,
          province_code: assignment.role.province_code || '',
          region_code: assignment.role.region_code || '',
        })
        await this.$store.dispatch('admin/fetchUsers')
      } catch (e) {
        this.managerError = e.message || 'خطا در حذف مدیر پروژه'
      } finally {
        this.savingManager = false
      }
    },
    openAdd() { this.editingId = null; this.form = { code: '', name: '', gateway: '' }; this.formError = null; this.showModal = true },
    openEdit(sys) { this.editingId = sys.id; this.form = { code: sys.code, name: sys.name, gateway: sys.gateway || '' }; this.formError = null; this.showModal = true },
    closeModal() { if (!this.saving) { this.showModal = false; this.editingId = null } },
    confirmDelete(s) { this.deleteTarget = s; this.deleteError = null },
    async save() {
      if (!this.form.code.trim()) { this.formError = 'کد سامانه الزامی است'; return }
      if (!this.form.name.trim()) { this.formError = 'نام سامانه الزامی است'; return }
      this.saving = true; this.formError = null
      try {
        await this.$store.dispatch(this.editingId ? 'admin/updateSystem' : 'admin/saveSystem',
          this.editingId ? { id: this.editingId, name: this.form.name.trim(), gateway: this.form.gateway.trim() } : this.form)
        this.showModal = false
        this.editingId = null
      } catch (e) { this.formError = e?.response?.data?.message || e?.message || 'خطا در ذخیره اطلاعات' }
      finally { this.saving = false }
    },
    async doDelete() {
      this.saving = true; this.deleteError = null
      try {
        await this.$store.dispatch('admin/deleteSystem', this.deleteTarget.id)
        this.deleteTarget = null
      } catch (e) { this.deleteError = e?.response?.data?.message || 'خطا در حذف' }
      finally { this.saving = false }
    },
    async toggle(sys) {
      this.togglingId = sys.id
      try {
        await this.$store.dispatch('admin/toggleSystem', { id: sys.id, is_active: sys.is_active != 0 ? 0 : 1 })
      } catch (e) { alert(e?.message || 'خطا در تغییر وضعیت') }
      finally { this.togglingId = null }
    },
  },
  created() { this.load() },
}
</script>

<style scoped>
.sm-toolbar { display:flex; gap:10px; margin-bottom:16px; flex-wrap:wrap; }
.sm-filter-input { flex:0 1 220px; }
.sm-project-manager { min-width:180px; }
.sm-select2 { width:100%; }
.sm-select2 >>> .vs__dropdown-toggle { min-height:38px; border:1px solid #d1d5db; border-radius:8px; padding:4px 8px; background:#fff; }
.sm-select2 >>> .vs__search { font-family:inherit; font-size:14px; text-align:right; }
.sm-select2 >>> .vs__selected { font-size:14px; }
.sm-manager-list { display:flex; flex-direction:column; gap:4px; }
.sm-manager-chip { color:#1f2937; font-size:12px; }
.sm-muted { color:#9ca3af; font-size:12px; }
.sm-btn-manager { background:#eff6ff; color:#1d4ed8; border-color:#93c5fd; }
.sm-btn-manager:hover { background:#dbeafe; }
.sm-manager-modal { max-width:560px; }
.sm-section-title { font-size:13px; font-weight:700; color:#374151; margin-bottom:8px; }
.sm-manager-assignments { margin-bottom:20px; }
.sm-manager-assignment { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:8px 10px; margin-bottom:6px; border:1px solid #e5e7eb; border-radius:8px; background:#f8fafc; }
.sm-assignment-meta { display:block; color:#6b7280; font-size:11px; margin-top:3px; }
.sm-input { flex:1; min-width:180px; padding:8px 12px; border:1px solid #d1d5db; border-radius:8px; font-size:14px; font-family:inherit; }
.sm-textarea { resize:vertical; min-height:72px; width:100%; }

.sm-card { background:#fff; border-radius:12px; box-shadow:0 1px 4px rgba(0,0,0,.06); overflow:hidden; }
.sm-state { padding:40px; text-align:center; color:#6b7280; display:flex; align-items:center; justify-content:center; gap:10px; }
.sm-error { color:#dc2626; }
.sm-spinner { width:20px; height:20px; border:3px solid #e5e7eb; border-top-color:#4a90d9; border-radius:50%; animation:spin .8s linear infinite; }
@keyframes spin { to { transform:rotate(360deg) } }

.sm-table-wrap { overflow-x:auto; }
.sm-table { width:100%; border-collapse:collapse; font-size:14px; }
.sm-table th { background:#f8fafc; padding:12px 16px; text-align:right; font-weight:600; color:#374151; border-bottom:1px solid #e5e7eb; }
.sm-table td { padding:11px 16px; border-bottom:1px solid #f3f4f6; color:#4b5563; }
.sm-table tr:last-child td { border-bottom:none; }
.sm-table tr:hover td { background:#f9fafb; }
.sm-actions { display:flex; gap:6px; }

.sm-badge { padding:3px 10px; border-radius:20px; font-size:12px; font-weight:600; }
.sm-badge-active   { background:#d1fae5; color:#065f46; }
.sm-badge-inactive { background:#fee2e2; color:#991b1b; }
.sm-badge-warn     { background:#fef3c7; color:#92400e; }
.sm-code  { background:#f3f4f6; color:#374151; padding:2px 7px; border-radius:5px; font-size:12px; }
.sm-gateway { font-size:12px; color:#6b7280; max-width:200px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.sm-btn-danger:disabled    { opacity:.4; cursor:not-allowed; }
.sm-btn-deactivate { background:#fff7ed; color:#c2410c; border-color:#fdba74; }
.sm-btn-deactivate:hover { background:#ffedd5; }
.sm-btn-activate   { background:#f0fdf4; color:#15803d; border-color:#86efac; }
.sm-btn-activate:hover   { background:#dcfce7; }
.sm-btn-deactivate:disabled, .sm-btn-activate:disabled { opacity:.5; cursor:not-allowed; }

.sm-btn { padding:7px 14px; border:1px solid #d1d5db; border-radius:8px; background:#fff; font-size:13px; cursor:pointer; transition:background .2s; white-space:nowrap; }
.sm-btn:hover { background:#f3f4f6; }
.sm-btn-primary { background:#4a90d9; color:#fff; border-color:#4a90d9; }
.sm-btn-primary:hover { background:#357abd; }
.sm-btn-primary:disabled { background:#93c5fd; cursor:not-allowed; }
.sm-btn-danger  { background:#fee2e2; color:#dc2626; border-color:#fca5a5; }
.sm-btn-danger:hover { background:#fecaca; }
.sm-btn-sm { padding:4px 10px; }

.sm-overlay { position:fixed; inset:0; background:rgba(0,0,0,.45); display:flex; align-items:center; justify-content:center; z-index:999; }
.sm-modal { background:#fff; border-radius:14px; padding:28px; min-width:340px; max-width:460px; width:90%; }
.sm-modal-sm { max-width:360px; }
.sm-modal-title { font-size:16px; font-weight:700; color:#1a2236; margin-bottom:20px; }
.sm-form { display:flex; flex-direction:column; gap:14px; margin-bottom:20px; }
.sm-field { display:flex; flex-direction:column; gap:5px; }
.sm-field label { font-size:13px; color:#374151; font-weight:600; }
.sm-field-row { flex-direction:row; align-items:center; gap:12px; }
.sm-modal-actions { display:flex; gap:10px; }
.sm-error-msg { margin-top:12px; color:#dc2626; font-size:13px; }
.sm-confirm-msg { font-size:14px; color:#4b5563; margin-bottom:20px; line-height:1.6; }
</style>