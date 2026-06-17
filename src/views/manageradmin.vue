<template>
  <div class="p-3" dir="rtl">
    <b-container fluid>
      <b-card class="mb-3">
        <template #header>
          <div class="d-flex justify-content-between align-items-center">
            <strong>مدیریت تسک‌ها</strong>
            <div>
              <b-button variant="success" size="sm" class="ml-1" @click="saveAll">ذخیره همه تغییرات</b-button>
              <b-button variant="outline-danger" size="sm" @click="showResetConfirm = true">بازگشت به پیش‌فرض</b-button>
            </div>
          </div>
        </template>

        <b-row class="mb-3">
          <b-col md="5">
            <b-input-group>
              <b-input-group-prepend is-text>🔍</b-input-group-prepend>
              <b-form-input v-model="search" placeholder="جستجو..." />
            </b-input-group>
          </b-col>
          <b-col md="3">
            <b-form-select v-model="selectedDomain" :options="domainOptions" />
          </b-col>
          <b-col md="auto" class="d-flex align-items-center">
            <b-badge variant="secondary" pill>{{ filteredRows.length }} فرآیند</b-badge>
          </b-col>
        </b-row>

        <b-table
          :items="filteredRows"
          :fields="fields"
          responsive
          bordered
          striped
          hover
          small
          show-empty
          empty-text="فرآیندی یافت نشد"
        >
          <template #cell(systemName)="{ item }">
            <span class="font-weight-bold">{{ item.systemName }}</span>
            <br /><small class="text-muted">{{ item.domain }}</small>
          </template>

          <template #cell(deadline)="{ item }">
            <b-badge :variant="getDeadlineBadge(item.deadline, item.executionDate)">
              {{ item.deadline || '—' }}
            </b-badge>
          </template>

          <template #cell(executionDate)="{ item }">
            <span :class="item.executionDate ? 'text-success' : 'text-muted'">
              {{ item.executionDate || 'انجام نشده' }}
            </span>
          </template>

          <template #cell(owner)="{ item }">
            {{ item.owner || '—' }}
          </template>

          <template #cell(actions)="{ item }">
            <b-button size="sm" variant="outline-primary" @click="openEdit(item)">ویرایش</b-button>
          </template>
        </b-table>
      </b-card>
    </b-container>

    <b-modal
      v-model="showModal"
      :title="modalTitle"
      size="lg"
      @ok="saveEdit"
      ok-title="ذخیره"
      cancel-title="لغو"
      ok-variant="success"
    >
      <b-form v-if="editForm">
        <b-row>
          <b-col md="12" class="mb-2">
            <b-form-group label="سامانه">
              <b-form-input :value="editForm.systemName" disabled />
            </b-form-group>
          </b-col>
          <b-col md="12" class="mb-2">
            <b-form-group label="عنوان فرآیند">
              <b-form-input v-model="editForm.title" />
            </b-form-group>
          </b-col>
          <b-col md="6" class="mb-2">
            <b-form-group label="ددلاین" description="فرمت: 1404/06/01">
              <b-form-input v-model="editForm.deadline" placeholder="1404/06/01" />
            </b-form-group>
          </b-col>
          <b-col md="6" class="mb-2">
            <b-form-group label="تاریخ اجرا" description="خالی بگذارید اگر انجام نشده">
              <b-form-input v-model="editForm.executionDate" placeholder="1404/06/01" />
            </b-form-group>
          </b-col>
          <b-col md="6" class="mb-2">
            <b-form-group label="مسئول">
              <b-form-select v-model="editForm.owner" :options="ownerOptions">
                <template #first>
                  <b-form-select-option :value="null">— انتخاب مسئول —</b-form-select-option>
                </template>
              </b-form-select>
              <small v-if="users.length === 0" class="text-muted">
                برای انتخاب مسئول، ابتدا کاربران را در صفحه مدیریت کاربران ثبت کنید.
              </small>
            </b-form-group>
          </b-col>
          <b-col md="6" class="mb-2">
            <b-form-group label="روزهای تأخیر">
              <b-form-input v-model="editForm.delayDays" type="number" placeholder="0" />
            </b-form-group>
          </b-col>
          <b-col md="12" class="mb-2">
            <b-form-group label="توضیحات">
              <b-form-textarea v-model="editForm.description" rows="3" placeholder="توضیحات تکمیلی..." />
            </b-form-group>
          </b-col>
        </b-row>
      </b-form>
    </b-modal>

    <b-modal
      v-model="showResetConfirm"
      title="بازگشت به پیش‌فرض"
      ok-title="بله، ریست کن"
      cancel-title="لغو"
      ok-variant="danger"
      @ok="confirmReset"
    >
      <p>تمام تغییرات ذخیره‌شده پاک می‌شوند. آیا مطمئنید؟</p>
    </b-modal>
  </div>
</template>

<script>
const STORAGE_KEY = 'managerAdminOverrides';
const SYSTEMS_KEY = 'managerSystems';
const USERS_KEY = 'managedUsers';

export default {
  name: 'ManagerAdmin',

  data() {
    return {
      search: '',
      selectedDomain: null,
      showModal: false,
      showResetConfirm: false,
      editForm: null,
      systems: [],
      overrides: {},
      users: [],
      fields: [
        { key: 'systemName', label: 'سامانه', sortable: true },
        { key: 'title', label: 'فرآیند', sortable: true },
        { key: 'deadline', label: 'ددلاین', sortable: true },
        { key: 'executionDate', label: 'تاریخ اجرا', sortable: true },
        { key: 'owner', label: 'مسئول' },
        { key: 'actions', label: 'عملیات' }
      ]
    };
  },

  computed: {
    modalTitle() {
      return this.editForm ? ('ویرایش: ' + this.editForm.title) : 'ویرایش';
    },

    allRows() {
      return this.systems.flatMap(sys =>
        sys.processes.map(p => ({
          ...p,
          systemId: sys.id,
          systemName: sys.name,
          domain: sys.domain
        }))
      );
    },

    filteredRows() {
      const q = this.search.toLowerCase();
      return this.allRows.filter(row => {
        const matchSearch = !q ||
          (row.title || '').toLowerCase().includes(q) ||
          (row.systemName || '').toLowerCase().includes(q) ||
          (row.owner || '').toLowerCase().includes(q);
        const matchDomain = !this.selectedDomain || row.domain === this.selectedDomain;
        return matchSearch && matchDomain;
      });
    },

    domainOptions() {
      const domains = [...new Set(this.systems.map(s => s.domain))].sort();
      return [
        { value: null, text: 'همه حوزه‌ها' },
        ...domains.map(d => ({ value: d, text: d }))
      ];
    },

    ownerOptions() {
      return this.users.map(u => ({
        value: u.fullName,
        text: u.fullName + (u.nationalCode ? ' — ' + u.nationalCode : '')
      }));
    }
  },

  methods: {
    loadData() {
      const savedUsers = localStorage.getItem(USERS_KEY);
      if (savedUsers) {
        this.users = JSON.parse(savedUsers);
      } else {
        this.users = [
          { id: 1001, fullName: 'علی رضایی', username: 'a.rezaei', nationalCode: '0012345678', mobile: '09121234567', role: 'operator', status: 'active' },
          { id: 1002, fullName: 'مریم محمدی', username: 'm.mohammadi', nationalCode: '0023456789', mobile: '09132345678', role: 'manager', status: 'active' },
          { id: 1003, fullName: 'حسین احمدی', username: 'h.ahmadi', nationalCode: '0034567890', mobile: '09143456789', role: 'operator', status: 'active' },
          { id: 1004, fullName: 'زهرا کریمی', username: 'z.karimi', nationalCode: '0045678901', mobile: '09154567890', role: 'accountant', status: 'active' },
          { id: 1005, fullName: 'محمد حسینی', username: 'm.hosseini', nationalCode: '0056789012', mobile: '09165678901', role: 'operator', status: 'active' }
        ];
        localStorage.setItem(USERS_KEY, JSON.stringify(this.users));
      }

      const savedOverrides = localStorage.getItem(STORAGE_KEY);
      this.overrides = savedOverrides ? JSON.parse(savedOverrides) : {};

      const savedSystems = localStorage.getItem(SYSTEMS_KEY);
      if (savedSystems) {
        const base = JSON.parse(savedSystems);
        this.systems = base.map(sys => ({
          ...sys,
          processes: sys.processes.map(p => {
            const key = String(p.id);
            return this.overrides[key] ? { ...p, ...this.overrides[key] } : { ...p };
          })
        }));
      } else {
        this.$bvToast.toast('لطفاً ابتدا یک بار صفحه manager را باز کنید تا داده‌ها بارگذاری شوند.', {
          title: 'داده‌ای یافت نشد',
          variant: 'warning',
          solid: true,
          toaster: 'b-toaster-bottom-left',
          noAutoHide: true
        });
      }
    },

    openEdit(item) {
      this.editForm = {
        id: item.id,
        systemId: item.systemId,
        systemName: item.systemName,
        title: item.title || '',
        deadline: item.deadline || '',
        executionDate: item.executionDate || '',
        owner: item.owner || '',
        description: item.description || '',
        delayDays: item.delayDays != null ? String(item.delayDays) : ''
      };
      this.showModal = true;
    },

    saveEdit() {
      if (!this.editForm) return;
      const { id, systemId } = this.editForm;

      const sysIndex = this.systems.findIndex(s => s.id === systemId);
      if (sysIndex === -1) return;

      const pIndex = this.systems[sysIndex].processes.findIndex(p => p.id === id);
      if (pIndex === -1) return;

      const updated = {
        ...this.systems[sysIndex].processes[pIndex],
        title: this.editForm.title,
        deadline: this.editForm.deadline || null,
        executionDate: this.editForm.executionDate || null,
        owner: this.editForm.owner || null,
        description: this.editForm.description || null,
        delayDays: this.editForm.delayDays || null
      };

      this.$set(this.systems[sysIndex].processes, pIndex, updated);

      this.overrides[String(id)] = {
        title: updated.title,
        deadline: updated.deadline,
        executionDate: updated.executionDate,
        owner: updated.owner,
        description: updated.description,
        delayDays: updated.delayDays
      };
    },

    saveAll() {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(this.overrides));
      this.$bvToast.toast('تغییرات با موفقیت ذخیره شد.', {
        title: 'ذخیره شد',
        variant: 'success',
        solid: true,
        toaster: 'b-toaster-bottom-left'
      });
    },

    confirmReset() {
      localStorage.removeItem(STORAGE_KEY);
      this.overrides = {};
      this.loadData();
      this.$bvToast.toast('داده‌ها به حالت پیش‌فرض بازگشتند.', {
        title: 'ریست شد',
        variant: 'info',
        solid: true,
        toaster: 'b-toaster-bottom-left'
      });
    },

    getDeadlineBadge(deadline, executionDate) {
      if (!deadline) return 'secondary';
      if (executionDate) return 'success';
      if (!this.$moment) return 'secondary';
      const today = this.$moment().startOf('day');
      const due = this.$moment(deadline, ['jYYYY/jMM/jDD', 'jYYYY-jMM-jDD']).startOf('day');
      if (!due.isValid()) return 'secondary';
      const diff = due.diff(today, 'days');
      if (diff < 0) return 'danger';
      if (diff === 0) return 'warning';
      if (diff <= 7) return 'info';
      return 'secondary';
    }
  },

  created() {
    this.loadData();
  }
};
</script>

<style scoped>
.table td {
  vertical-align: middle;
}
</style>
