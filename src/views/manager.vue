<template>
  <div class="p-3 main-content">
<b-container fluid>



<b-card class="mb-4 gantt-card">
  
  <template #header>
    <div class="gantt-excel-header">
      
      <div class="gantt-header-text">
        <div class="gantt-header-title">تقویم اجرایی رویدادهای مرکز توسعه آموزش مجازی، فناوری و امنیت اطلاعات</div>
        <div class="gantt-header-sub">رئیس مرکز: جناب آقای محمود حبیبی</div>
      </div>
      <div class="gantt-header-spacer"></div>
    </div>
  </template>

  <div class="gantt-wrapper">



    <!-- ردیف تگ‌های آماری -->
    <div class="gantt-stat-row">
          <!-- نوار ناوبری زمانی -->
    <div class="gantt-nav" v-if="true || totalGanttDays > ganttWindowSize">
      <b-button size="sm" variant="outline-secondary" @click="ganttPrev">
        ◀ قبلی
      </b-button>
      <div class="gantt-nav-info">
        <span class="gantt-nav-range">
          <!-- {{ fromDate || '' }}
          <template v-if="fromDate && toDate"> — </template>
          {{ toDate || '' }} -->
          
        <b-badge variant="secondary" pill class="gantt-nav-badge">
          {{ selectedRangeDays }} روز
        </b-badge>
        </span>
        <b-progress
          class="gantt-nav-progress"
          :value="ganttWindowOffset"
          :max="totalGanttDays - ganttWindowSize"
          height="4px"
          variant="primary"
        />
      </div>
      <div class="gantt-date-filter-inline">
        <span class="gantt-date-filter-label">از</span>
        <date-picker
          v-model="tempFromDate"
          format="jYYYY/jMM/jDD"
          display-format="jYYYY/jMM/jDD"
          locale="fa"
          type="date"
          auto-submit
          clearable
          :max="tempToDate"
          input-class="gantt-date-input"
          placeholder="از تاریخ"
        />
        <span class="gantt-date-filter-label">تا</span>
        <date-picker
          v-model="tempToDate"
          format="jYYYY/jMM/jDD"
          display-format="jYYYY/jMM/jDD"
          locale="fa"
          type="date"
          auto-submit
          clearable
          :min="tempFromDate"
          input-class="gantt-date-input"
          placeholder="تا تاریخ"
        />
        <b-button variant="primary" size="sm" @click="applyDateFilter">اعمال</b-button>
        <b-button variant="outline-secondary" size="sm" @click="resetDateFilter">حذف</b-button>
      </div>
      <b-button size="sm" variant="outline-primary" @click="ganttGoToToday">امروز</b-button>
      <b-button size="sm" variant="outline-secondary" @click="ganttNext">
        بعدی ▶
      </b-button>
    </div>
      <div class="gantt-stat-range-filter gantt-nav">
      <div>
        <button
          class="gantt-range-btn"
          :class="{ 'gantt-range-btn--active': deadlineFilter === 'today' }"
          @click="goToToday"
        >امروز</button>
        <button
          class="gantt-range-btn"
          :class="{ 'gantt-range-btn--active': deadlineFilter === 'week' }"
          @click="goToCurrentWeek"
        >هفته جاری</button>
        <button
          class="gantt-range-btn"
          :class="{ 'gantt-range-btn--active': deadlineFilter === null }"
          @click="goToAll"
        >همه</button>
        </div>
<div >
        <span class="gantt-stat-total">
        📋 {{ ganttItems.length }} تسک
      </span>
      <span
        class="gantt-stat-tag gantt-stat-danger"
        :class="{ 'gantt-stat-tag--active': deadlineFilter === 'overdue' }"
        @click="deadlineFilter = deadlineFilter === 'overdue' ? null : 'overdue'"
      >
        ⚠️ {{ dashboardStats.overdue }} تأخیر
      </span>
      <span
        class="gantt-stat-tag gantt-stat-warning"
        :class="{ 'gantt-stat-tag--active': deadlineFilter === 'today' }"
        @click="deadlineFilter = deadlineFilter === 'today' ? null : 'today'"
      >
        ⏰ {{ dashboardStats.today }} امروز
      </span>
      <span
        class="gantt-stat-tag gantt-stat-info"
        :class="{ 'gantt-stat-tag--active': deadlineFilter === 'week' }"
        @click="deadlineFilter = deadlineFilter === 'week' ? null : 'week'"
      >
        📅 {{ dashboardStats.upcoming }} هفته آینده
      </span>
      <span
        class="gantt-stat-tag gantt-stat-success"
        :class="{ 'gantt-stat-tag--active': deadlineFilter === null }"
        @click="deadlineFilter = null"
      >
        ✅ {{ dashboardStats.done }} انجام شده
      </span>
      </div>
      </div>
    </div>

    <!-- ساختار اصلی گانت: ستون ثابت چپ + ناحیه اسکرول مشترک -->
    <div class="gantt-main">

      <!-- ستون ثابت چپ -->
      <div class="gantt-left-col">
        <div class="gantt-year-merged-col">
          <button class="gantt-year-btn-v" @click="shiftYear(+1)" title="سال بعد">▲</button>
          <div class="gantt-year-box-v" @click="filterByYear(activeYear)" title="فیلتر بر اساس سال">{{ activeYear }}</div>
          <button class="gantt-year-btn-v" @click="shiftYear(-1)" title="سال قبل">▼</button>
        </div>
        <div v-if="ganttItems.length > 0" class="gantt-title-col gantt-master-label">رویداد</div>
      </div>

      <!-- ناحیه اسکرول مشترک -->
      <div class="gantt-scroll-area" ref="ganttScrollArea">

        <!-- ردیف ماه‌ها -->
        <div class="gantt-date-row gantt-month-row">
          <div class="gantt-month-strip" :style="{ width: (timelineDays.length * dayWidth) + 'px' }">
            <div
              v-for="m in ganttHeaderMonths"
              :key="m.key"
              class="gantt-month-cell gantt-clickable"
              :class="{ 'gantt-month-selected': selectedMonthKey === m.key }"
              :style="{ width: (m.count * dayWidth) + 'px', flex: 'none' }"
              @click="filterByMonth(m.key)"
              :title="'فیلتر ماه ' + m.month"
            >
              {{ m.month }}
            </div>
          </div>
        </div>

        <!-- ردیف هفته‌ها -->
        <div class="gantt-date-row gantt-week-row">
          <div class="gantt-week-strip" :style="{ width: (timelineDays.length * dayWidth) + 'px' }">
            <div
              v-for="w in flatGanttWeeks"
              :key="w.key"
              class="gantt-week-cell gantt-clickable"
              :class="{ 'gantt-week-selected': selectedWeekIndex === w.weekIndex && selectedMonthKey === w.monthKey }"
              :style="{ width: (w.count * dayWidth) + 'px', flex: 'none' }"
              @click="filterByHeaderWeek(w)"
              :title="w.label"
            >
              {{ w.label }}
            </div>
          </div>
        </div>

        <!-- ردیف روزها -->
        <div class="gantt-date-row gantt-day-row">
          <div class="gantt-calendar" :style="{ width: (timelineDays.length * dayWidth) + 'px' }">
            <div
              v-for="day in timelineDays"
              :key="day.date"
              class="gantt-day gantt-clickable"
              :class="{ 'gantt-day-selected': selectedDayDate === day.date }"
              :style="{ width: dayWidth + 'px' }"
              @click="filterByDay(day.date)"
              :title="day.date"
            >
              <div class="gantt-day-name">{{ day.dayOfWeek }}</div>
              <div>{{ day.day }}</div>
            </div>
          </div>
        </div>

        <!-- ردیف رویداد -->
        <div v-if="ganttItems.length === 0" class="gantt-empty-wrapper" :style="{ width: (timelineDays.length * dayWidth) + 'px' }">
          <div class="gantt-empty">رویدادی در این زمان ثبت نشده است!</div>
        </div>

        <div
          v-if="ganttItems.length > 0"
          class="gantt-master-project-body"
          :style="{ width: (timelineDays.length * dayWidth) + 'px', height: ((maxProjectLane + 1) * 72 + 16) + 'px' }"
        >
          <div
            v-for="item in ganttItemsWithLanes"
            :key="item.id"
            class="gantt-event"
            :style="{
              right: (item.dayOffset * dayWidth) + 'px',
              top: (item.lane * 72 + 8) + 'px',
              backgroundColor: getGanttEventStyle(item).backgroundColor,
              borderColor: getGanttEventStyle(item).borderColor,
              color: getGanttEventStyle(item).color
            }"
            @click="showTaskDetails(item)"
          >
            <div class="gantt-event-system-tag">{{ item.systemName }}</div>
            <div class="gantt-event-title">{{ item.title }}</div>
            <div class="gantt-event-date">{{ item.deadline }}</div>
          </div>
        </div>

      </div>
    </div>

  </div>

</b-card>

<!-- دکمه نمایش نمودارها -->
<div class="charts-toggle-row mb-2">
  <b-button variant="outline-secondary" size="sm" class="charts-toggle-btn" @click="toggleCharts">
    📊 {{ showCharts ? 'پنهان کردن نمودارها' : 'نمایش نمودارها' }}
  </b-button>
</div>

<!-- بخش نمودارهای مدیریتی -->
<b-card v-if="showCharts" class="mb-3 charts-section">
  <template #header>
    <div class="d-flex align-items-center justify-content-between">
      <strong>📊 نمودارهای مدیریتی</strong>
      <div class="d-flex align-items-center" style="gap:12px">
        <div class="chart-scope-toggle">
          <button
            class="chart-scope-btn"
            :class="{ active: chartUseFilter }"
            @click="chartUseFilter = true"
          >بازه فیلتر</button>
          <button
            class="chart-scope-btn"
            :class="{ active: !chartUseFilter }"
            @click="chartUseFilter = false"
          >کل داده‌ها</button>
        </div>
        <!-- <b-button size="sm" variant="outline-secondary" @click="showCharts = false; destroyCharts()">✕ بستن</b-button> -->
      </div>
    </div>
  </template>
  <b-row>
    <b-col md="6" class="mb-3">
      <div class="chart-box">
        <div class="chart-title">وضعیت تسک‌ها</div>
        <canvas ref="chartStatus" height="260"></canvas>
      </div>
    </b-col>
    <b-col md="6" class="mb-3">
      <div class="chart-box">
        <div class="chart-title">نرخ تکمیل به تفکیک حوزه</div>
        <canvas ref="chartCompletion" height="260"></canvas>
      </div>
    </b-col>
    <b-col md="12" class="mb-3">
      <div class="chart-box">
        <div class="chart-title">تسک‌ها به تفکیک حوزه</div>
        <canvas ref="chartDomain" height="260"></canvas>
      </div>
    </b-col>
  </b-row>
</b-card>

    <b-card class="mb-3 filter-card">
      <b-row align-v="center">
        <b-col md="4">
          <b-input-group>
            <b-input-group-prepend is-text>🔍</b-input-group-prepend>
            <b-form-input v-model="search" placeholder="جستجو در سامانه‌ها و فرآیندها..." />
          </b-input-group>
        </b-col>
        <b-col md="2">
          <b-form-select v-model="selectedDomain" :options="domainOptions" />
        </b-col>
        <b-col md="2">
          <b-form-select v-model="selectedStatus" :options="statusOptions" />
        </b-col>
        <b-col md="2">
          <b-form-select v-model="deadlineFilter" :options="deadlineOptions" />
        </b-col>
        <b-col md="2">
          <b-button variant="outline-danger" block size="sm" @click="resetFilters">حذف فیلترها</b-button>
        </b-col>
      </b-row>
      <div class="mt-2 d-flex align-items-center justify-content-between">
        <b-badge variant="secondary" pill>{{ filteredSystems.length }} سامانه یافت شد</b-badge>
        <small class="text-muted">برای فیلتر سریع روی کارت‌های آماری بالا کلیک کنید</small>
      </div>
    </b-card>

      <b-card class="mb-4">

      <b-table :items="upcomingProcesses" :fields="upcomingFields" responsive striped hover small>
        <template #cell(status)="row">

          <div style="min-width:220px">

            <b-progress height="20px" :value="getWeekProgress(
              row.item.deadline,
              row.item.executionDate
            )
              " :variant="getWeekProgressVariant(
        row.item.deadline,
        row.item.executionDate
      )
        " />

            <small class="d-block mt-1">
              {{
                row.item.deadlineInfo.text
              }}
            </small>

          </div>
        </template>

      </b-table>
    </b-card>

    <b-card v-for="system in pagedSystems" :key="system.id" class="mb-2 system-card">
      <div class="d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center">
          <div class="domain-badge ml-3">{{ system.domain }}</div>
          <div>
            <div class="system-name">{{ system.name }}</div>
            <small class="text-muted">{{ system.moavenat }}</small>
          </div>
        </div>
        <div class="d-flex align-items-center">
          <b-badge variant="light" class="ml-2 process-count-badge">{{ system.processes.length }} فرآیند</b-badge>
          <b-button size="sm" variant="outline-primary" v-b-toggle="'collapse-' + system.id">جزئیات</b-button>
        </div>
      </div>

      <b-collapse :id="'collapse-' + system.id" class="mt-3">
        <b-table :items="system.processes" :fields="fields" responsive small bordered>
          <template #cell(status)="row">
            <b-badge :variant="getDeadlineInfo(row.item.deadline, row.item.executionDate).variant">
              {{ getDeadlineInfo(row.item.deadline, row.item.executionDate).text }}
            </b-badge>
          </template>
        </b-table>
      </b-collapse>
    </b-card>

    <div class="text-center my-4" v-if="pagedSystems.length < filteredSystems.length">
      <div class="mb-2">
        <small class="text-muted">نمایش {{ pagedSystems.length }} از {{ filteredSystems.length }} سامانه</small>
      </div>
      <b-button variant="primary" class="load-more-btn" @click="loadMore">
        نمایش {{ Math.min(pageSize, filteredSystems.length - pagedSystems.length) }} سامانه دیگر
      </b-button>
    </div>
    <div class="text-center my-3" v-else-if="filteredSystems.length > pageSize">
      <small class="text-muted">همه {{ filteredSystems.length }} سامانه نمایش داده شد</small>
    </div>

<!-- مودال جزئیات تسک -->
<b-modal
  v-model="showTaskModal"
  :title="'جزئیات تسک: ' + (selectedTask ? selectedTask.title : '')"
  size="lg"
  hide-footer
  @hide="closeModal"
>
  <template v-if="selectedTask">
    <b-row class="mb-3">
      <b-col md="6">
        <b-card bg-variant="light" class="text-center">
          <h5>{{ selectedTask.title }}</h5>
          <small class="text-muted">{{ selectedTask.systemName }}</small>
        </b-card>
      </b-col>
      <b-col md="6">
        <b-card 
          :bg-variant="getStatusBadgeVariant(selectedTask.deadlineInfo.status)"
          :text-variant="selectedTask.deadlineInfo.status === 'done' ? 'dark' : 'white'"
          class="text-center"
        >
          <h5>{{ getStatusText(selectedTask.deadlineInfo.status, selectedTask.deadlineInfo) }}</h5>
          <small>وضعیت تسک</small>
        </b-card>
      </b-col>
    </b-row>

    <b-table
      :items="[
        { field: 'سامانه', value: selectedTask.systemName },
        { field: 'زیرشاخه', value: selectedTask.title },
        { field: 'ددلاین', value: selectedTask.deadline },
        { field: 'زمان اجرا', value: selectedTask.executionDate || 'انجام نشده' },
        { field: 'مسئول', value: selectedTask.owner || 'نامشخص' },
        { field: 'برچسب', value: selectedTask.tag },
        { field: 'وضعیت ددلاین', value: selectedTask.deadlineInfo.text },
        { field: 'شناسه', value: selectedTask.id }
      ]"
      :fields="[
        { key: 'field', label: 'مشخصات' },
        { key: 'value', label: 'مقدار' }
      ]"
      bordered
      striped
      small
    ></b-table>

    <template v-if="selectedTask.deadlineInfo.status === 'overdue'">
      <b-alert show variant="danger" class="mt-3">
        <strong>⚠️ هشدار تاخیر!</strong>
        <br />
        این تسک {{ selectedTask.deadlineInfo.text }} از ددلاین خود عبور کرده است.
      </b-alert>
    </template>

    <template v-if="selectedTask.deadlineInfo.status === 'today'">
      <b-alert show variant="warning" class="mt-3">
        <strong>⏰ ددلاین امروز!</strong>
        <br />
        این تسک باید تا پایان امروز انجام شود.
      </b-alert>
    </template>

    <template v-if="selectedTask.deadlineInfo.status === 'done'">
      <b-alert show variant="success" class="mt-3">
        <strong>✅ انجام شده</strong>
        <br />
        {{ selectedTask.deadlineInfo.text }}
      </b-alert>
    </template>

    <div class="mt-3 d-flex justify-content-between align-items-center">
      <b-button variant="bale" class="btn-bale" @click="shareToBAle(selectedTask)">
        <img src="https://bale.ai/favicon.ico" width="16" height="16" style="margin-left:5px;vertical-align:middle" onerror="this.style.display='none'" />
        ارسال به بله
      </b-button>
      <b-button variant="primary" @click="closeModal">بستن</b-button>
    </div>
  </template>
</b-modal>
  </b-container>
  </div>
</template>
<script>
import Chart from 'chart.js';
import DatePicker from 'vue-persian-datetime-picker';

export default window.__sfcOptions = {
  name: "SystemsCalendar",

  components: { DatePicker },

  data() {
    return {
      activeYear: null,
      selectedMonthKey: null,
      selectedWeekIndex: null,
      selectedDayDate: null,
      showTaskModal: false,
    showCharts: false,
    chartUseFilter: false,
    selectedTask: null,
      selectedTag: null,
dayWidth: 45,
tempFromDate: null,
    tempToDate: null,
fromDate: null,
    toDate: null,
    filterFromDate: null,
    filterToDate: null,
      upcomingFields: [
        {
          key: "systemName",
          label: "سامانه"
        },
        {
          key: "title",
          label: "زیرشاخه"
        },
        {
          key: "deadline",
          label: "ددلاین"
        },
        {
          key: "status",
          label: "وضعیت"
        }
      ],
      search: "",

      selectedDomain: null,
      selectedStatus: null,
      deadlineFilter: 'week',
      pageSize: 15,
      visibleCount: 15,
      ganttWindowSize: 90,
      ganttWindowOffset: 0,

      fields: [
        {
          key: "title",
          label: "زیرشاخه / فرآیند"
        },
        {
          key: "deadline",
          label: "ددلاین"
        },{
          key: "executionDate",
          label: "زمان اجرا"
        },
        {
          key: "owner",
          label: "مسئول"
        },
        {
          key: "status",
          label: "وضعیت"
        }
      ],

      systems: [
        {
                "id": 1,
                "name": "سازماندهی مدرسه",
                "domain": "دانش آموزی",
                "moavenat": "دانش آموزی",
                "processes": [
                        {
                                "id": 1001,
                                "title": "تعریف سازمان مدرسه",
                                "deadline": "1404/02/15",
                                "executionDate": "1404/02/15",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 1002,
                                "title": "نهایی‌سازی کلاس‌بندی",
                                "deadline": "1404/07/01",
                                "executionDate": "1404/07/01",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 1003,
                                "title": "انتخاب واحد دانش‌آموزان",
                                "deadline": "1404/07/15",
                                "executionDate": "1404/07/15",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 1004,
                                "title": "تخصیص معلم به درس گروه",
                                "deadline": "1404/07/15",
                                "executionDate": "1404/07/15",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 1005,
                                "title": "چاپ دفتر آمار سال تحصیلی جدید",
                                "deadline": "1404/08/01",
                                "executionDate": "1404/08/01",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 1006,
                                "title": "ایجاد سال تحصیلی",
                                "deadline": "1405/04/01",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 1007,
                                "title": "فعالیت های سازماندهی مدرسه",
                                "deadline": "1405/04/01",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 1008,
                                "title": "دریافت مجوز رشته‌های فنی و کاردانش",
                                "deadline": "1405/04/01",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 1009,
                                "title": "کلاس‌بندی دانش‌آموزان",
                                "deadline": "1405/06/01",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 2,
                "name": "ارزیابی کارکنان",
                "domain": "منابع انسانی",
                "moavenat": "منابع انسانی",
                "processes": [
                        {
                                "id": 2001,
                                "title": "ثبت درخواست",
                                "deadline": "1404/06/01",
                                "executionDate": "1404/06/01",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 2002,
                                "title": "اعلام نظر",
                                "deadline": "1404/06/15",
                                "executionDate": "1404/06/15",
                                "owner": null,
                                "delayDays": "0"
                        }
                ]
        },
        {
                "id": 3,
                "name": "شاد",
                "domain": "آموزش مجازی",
                "moavenat": "آموزش مجازی",
                "processes": [
                        {
                                "id": 3001,
                                "title": "تحویل فایل بالکی دانش آموزان و مدارس",
                                "deadline": "1404/06/25",
                                "executionDate": "1404/06/25",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 3002,
                                "title": "سرویس ارسال تغییرات دانش‌آموزان، معلمان، مدیران، و گروه درس‌ها به شاد",
                                "deadline": "1404/08/01",
                                "executionDate": "1404/10/23",
                                "owner": null,
                                "description": "مشکلاتی در بروزرسانی شاد وجود دارد. طبق اعلام ایزایران، تغییر ارسال شده ولی در شاد آپدیت نشده اند. تاخیر به وجود آمده جهت هماهنگی در ارسال تلفن، بین حراست و همراه اول بوده است.",
                                "delayDays": "82"
                        },
                        {
                                "id": 3003,
                                "title": "برگزاری منظم جلسات کمیته اجرایی و کمیته فنی",
                                "deadline": "1404/08/25",
                                "executionDate": "1404/08/25",
                                "owner": null,
                                "description": "هر هفته استمرار دارد",
                                "delayDays": "0"
                        },
                        {
                                "id": 3004,
                                "title": "تشکیل گروه درس ها",
                                "deadline": "1404/09/01",
                                "executionDate": "1404/10/01",
                                "owner": null,
                                "description": "مشکل کد گروه درسها و حذف گروههای قبلی وجود دارد",
                                "delayDays": "30"
                        },
                        {
                                "id": 3005,
                                "title": "برگزاری منظم جلسات کمیسیون تنظیم مقررات شاد و تدوین دستورالعمل فعالیت شرکتها",
                                "deadline": "1404/09/20",
                                "executionDate": "1404/09/20",
                                "owner": null,
                                "description": "هر دو هفته یکبار",
                                "delayDays": "0"
                        }
                ]
        },
        {
                "id": 4,
                "name": "نورچشم (نماز)",
                "domain": "پرورشی",
                "moavenat": "پرورشی",
                "processes": [
                        {
                                "id": 4001,
                                "title": "ثبت درخواست های مدارس",
                                "deadline": "1404/07/01",
                                "executionDate": "1404/07/01",
                                "owner": null,
                                "delayDays": "0"
                        }
                ]
        },
        {
                "id": 5,
                "name": "فرم آگاهی از سلامت تربیت بدنی",
                "domain": "تربیت بدنی",
                "moavenat": "تربیت بدنی",
                "processes": [
                        {
                                "id": 5001,
                                "title": "تکمیل فرم آگاهی از سلامت",
                                "deadline": "1404/07/01",
                                "executionDate": "1404/07/01",
                                "owner": null,
                                "delayDays": "0"
                        }
                ]
        },
        {
                "id": 6,
                "name": "سامانه جامع رفاهی",
                "domain": "رفاه",
                "moavenat": "رفاه",
                "processes": [
                        {
                                "id": 6001,
                                "title": "ثبت مراکز رفاهی و رستوران ها",
                                "deadline": "1404/07/01",
                                "executionDate": "1404/07/01",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 6002,
                                "title": "پیاده سازی و تحویل UI",
                                "deadline": "1404/09/30",
                                "executionDate": "1404/09/30",
                                "owner": "انجام شده",
                                "description": "UI قسمت جستجو در سامانه اسکان تحویل و اجرا شده. صفحه ورود به سامانه هم لازمست اصلاح شود.",
                                "delayDays": "0"
                        },
                        {
                                "id": 6003,
                                "title": "ثبت مراکز درمانی و درمانگاهها",
                                "deadline": "1404/10/15",
                                "executionDate": null,
                                "owner": null,
                                "description": "در شرح خدمات نیست.",
                                "delayDays": "49"
                        },
                        {
                                "id": 6004,
                                "title": "اسکان: اسکان موقت نوروز",
                                "deadline": "1404/11/15",
                                "executionDate": null,
                                "owner": null,
                                "description": "انجام شده. فیدبکی در خصوص سامانه از حوزه بهره بردار نداشته ایم.",
                                "delayDays": "19"
                        },
                        {
                                "id": 6005,
                                "title": "اسکان: اسکان موقت تابستان",
                                "deadline": "1405/03/15",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 7,
                "name": "انتقال ماموریت",
                "domain": "منابع انسانی",
                "moavenat": "منابع انسانی",
                "processes": [
                        {
                                "id": 7001,
                                "title": "ثبت درخواست انتقال ورودی و خروجی",
                                "deadline": "1404/07/01",
                                "executionDate": "1404/07/01",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 7002,
                                "title": "تایید درخواست",
                                "deadline": "1404/07/01",
                                "executionDate": "1404/07/01",
                                "owner": null,
                                "delayDays": "0"
                        }
                ]
        },
        {
                "id": 8,
                "name": "پرسنل خارج از کشور",
                "domain": "منابع انسانی",
                "moavenat": "منابع انسانی",
                "processes": [
                        {
                                "id": 8001,
                                "title": "ثبت مجوز",
                                "deadline": "1404/07/01",
                                "executionDate": "1404/07/01",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 8002,
                                "title": "ثبت نیروهای محلی",
                                "deadline": "1404/07/01",
                                "executionDate": "1404/07/01",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 8003,
                                "title": "صدور حکم",
                                "deadline": "1404/07/01",
                                "executionDate": "1404/07/01",
                                "owner": null,
                                "delayDays": "0"
                        }
                ]
        },
        {
                "id": 9,
                "name": "جذب و استخدام",
                "domain": "منابع انسانی",
                "moavenat": "منابع انسانی",
                "processes": [
                        {
                                "id": 9001,
                                "title": "تشکیل پرونده",
                                "deadline": "1404/07/01",
                                "executionDate": "1404/07/01",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 9002,
                                "title": "تخصیص کد پرسنلی",
                                "deadline": "1404/07/01",
                                "executionDate": "1404/07/01",
                                "owner": null,
                                "delayDays": "0"
                        }
                ]
        },
        {
                "id": 10,
                "name": "حضور و غیاب",
                "domain": "منابع انسانی",
                "moavenat": "منابع انسانی",
                "processes": [
                        {
                                "id": 10001,
                                "title": "کارکرد",
                                "deadline": "1404/07/01",
                                "executionDate": "1404/07/01",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 10002,
                                "title": "ثبت درخواستها",
                                "deadline": "1404/07/01",
                                "executionDate": "1404/07/01",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 10003,
                                "title": "تایید درخواستها",
                                "deadline": "1404/07/01",
                                "executionDate": "1404/07/01",
                                "owner": null,
                                "delayDays": "0"
                        }
                ]
        },
        {
                "id": 11,
                "name": "کارت پرسنلی",
                "domain": "منابع انسانی",
                "moavenat": "منابع انسانی",
                "processes": [
                        {
                                "id": 11001,
                                "title": "ثبت درخواست",
                                "deadline": "1404/07/01",
                                "executionDate": "1404/07/01",
                                "owner": null,
                                "description": "سامانه جدید هنوز انجام نشده است.",
                                "delayDays": "0"
                        },
                        {
                                "id": 11002,
                                "title": "ثبت درخواست",
                                "deadline": "1404/07/01",
                                "executionDate": "1404/07/01",
                                "owner": null,
                                "description": "سامانه جدید هنوز انجام نشده است.",
                                "delayDays": "0"
                        }
                ]
        },
        {
                "id": 12,
                "name": "کارگزینی",
                "domain": "منابع انسانی",
                "moavenat": "منابع انسانی",
                "processes": [
                        {
                                "id": 12001,
                                "title": "صدور حکم",
                                "deadline": "1404/07/01",
                                "executionDate": "1404/07/01",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 12002,
                                "title": "صدور حکم رتبه بندی",
                                "deadline": "1404/07/01",
                                "executionDate": "1404/07/01",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 12003,
                                "title": "صدور ابلاغ اداری",
                                "deadline": "1404/07/01",
                                "executionDate": "1404/07/01",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 12004,
                                "title": "ثبت مجوز ها(استمرار ، معلولیت )",
                                "deadline": "1404/07/01",
                                "executionDate": "1404/07/01",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 12005,
                                "title": "ثبت رویداد مرخصی (استعلاجی، زایمان )",
                                "deadline": "1404/07/01",
                                "executionDate": "1404/07/01",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 12006,
                                "title": "صدور حکم سنوات ارفاقی",
                                "deadline": "1404/12/28",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 12007,
                                "title": "ثبت مجوز اشتغال نیروهای قراردادی",
                                "deadline": "1405/01/01",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 12008,
                                "title": "احکام ضریب سال",
                                "deadline": "1405/01/15",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 13,
                "name": "متعهدین خدمت",
                "domain": "منابع انسانی",
                "moavenat": "منابع انسانی",
                "processes": [
                        {
                                "id": 13001,
                                "title": "کارت پایان خدمت",
                                "deadline": "1404/07/01",
                                "executionDate": "1404/07/01",
                                "owner": null,
                                "delayDays": "0"
                        }
                ]
        },
        {
                "id": 14,
                "name": "مدیریت امور بانشتگان",
                "domain": "منابع انسانی",
                "moavenat": "منابع انسانی",
                "processes": [
                        {
                                "id": 14001,
                                "title": "ثبت درخواست اعاده به خدمت",
                                "deadline": "1404/07/01",
                                "executionDate": "1404/07/01",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 14002,
                                "title": "تایید درخواست",
                                "deadline": "1404/07/01",
                                "executionDate": "1404/07/01",
                                "owner": null,
                                "delayDays": "0"
                        }
                ]
        },
        {
                "id": 15,
                "name": "نقل و انتقال فرهنگیان",
                "domain": "منابع انسانی",
                "moavenat": "منابع انسانی",
                "processes": [
                        {
                                "id": 15001,
                                "title": "ثبت مجوز انتقال اداری",
                                "deadline": "1404/07/01",
                                "executionDate": "1404/07/01",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 15002,
                                "title": "ثبت درخواست انتقال آموزشی",
                                "deadline": "1405/03/01",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 15003,
                                "title": "رسیدگی به درخواستهای انتقال آموزشی",
                                "deadline": "1405/03/15",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 16,
                "name": "پرسنلی تحت وب",
                "domain": "منابع انسانی",
                "moavenat": "منابع انسانی",
                "processes": [
                        {
                                "id": 16001,
                                "title": "جمع آوری نیازمندیها و تحلیل سامانه",
                                "deadline": "1404/07/09",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "145"
                        },
                        {
                                "id": 16002,
                                "title": "معماری سیستم و دیتا مدل سامانه",
                                "deadline": "1404/07/21",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "133"
                        },
                        {
                                "id": 16003,
                                "title": "UI/Ux",
                                "deadline": "1404/09/21",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "73"
                        },
                        {
                                "id": 16004,
                                "title": "بک اند",
                                "deadline": "1404/09/21",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "73"
                        },
                        {
                                "id": 16005,
                                "title": "فرانت اند",
                                "deadline": "1404/09/21",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "73"
                        },
                        {
                                "id": 16006,
                                "title": "تست سامانه",
                                "deadline": "1404/10/09",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "55"
                        },
                        {
                                "id": 16007,
                                "title": "راه اندازی و پایلوت سامانه",
                                "deadline": "1404/10/25",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "39"
                        },
                        {
                                "id": 16008,
                                "title": "استقرار اولیه و آموزش کاربران",
                                "deadline": "1404/11/30",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "4"
                        }
                ]
        },
        {
                "id": 17,
                "name": "انتخابات الکترونیکی انجمن اولیا",
                "domain": "انجمن اولیا",
                "moavenat": "انجمن اولیا",
                "processes": [
                        {
                                "id": 17001,
                                "title": "انتخابات الکترونیکی مدارس",
                                "deadline": "1404/07/15",
                                "executionDate": "1404/07/15",
                                "owner": null,
                                "delayDays": "0"
                        }
                ]
        },
        {
                "id": 18,
                "name": "نورینو",
                "domain": "پرورشی",
                "moavenat": "پرورشی",
                "processes": [
                        {
                                "id": 18001,
                                "title": "ثبت نام رویدادهای پرورشی",
                                "deadline": "1404/07/15",
                                "executionDate": "1404/07/15",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 18002,
                                "title": "ثبت نام اعتکاف دانش آموزی",
                                "deadline": "1404/09/15",
                                "executionDate": "1404/09/09",
                                "owner": null
                        }
                ]
        },
        {
                "id": 19,
                "name": "جشنواره رویش جوانه ها (شاهد)",
                "domain": "شاهد",
                "moavenat": "شاهد",
                "processes": [
                        {
                                "id": 19001,
                                "title": "شروع جشنواره",
                                "deadline": "1404/07/15",
                                "executionDate": "1404/07/15",
                                "owner": null,
                                "delayDays": "0"
                        }
                ]
        },
        {
                "id": 20,
                "name": "جایزه بنیاد البرز",
                "domain": "متوسطه",
                "moavenat": "متوسطه",
                "processes": [
                        {
                                "id": 20001,
                                "title": "داوری",
                                "deadline": "1404/07/15",
                                "executionDate": "1404/07/15",
                                "owner": null,
                                "delayDays": "0"
                        }
                ]
        },
        {
                "id": 21,
                "name": "اجتماعات یادگیری معلمان ابتدایی و شمیم متوسطه",
                "domain": "ابتدایی",
                "moavenat": "ابتدایی",
                "processes": [
                        {
                                "id": 21001,
                                "title": "عضویت معلمان و کارکنان آموزشی و فعال شدن اجتماعات",
                                "deadline": "1404/07/15",
                                "executionDate": "1404/08/15",
                                "owner": null,
                                "delayDays": "30"
                        }
                ]
        },
        {
                "id": 22,
                "name": "بازماندگان از تحصیل",
                "domain": "ابتدایی",
                "moavenat": "ابتدایی",
                "processes": [
                        {
                                "id": 22001,
                                "title": "دریافت اسامی مهاجرین به خارج از کشور، آموزش ناپذیر، حوزوی ها، و ...",
                                "deadline": "1404/08/01",
                                "executionDate": "1404/08/25",
                                "owner": null,
                                "description": "فایل بازمانده از ثبت احوال با تاخیر تحویل داده شد",
                                "delayDays": "24"
                        }
                ]
        },
        {
                "id": 23,
                "name": "ثبت نام",
                "domain": "دانش آموزی",
                "moavenat": "دانش آموزی",
                "processes": [
                        {
                                "id": 23001,
                                "title": "ثبت‌نام مدارس بزرگسالان و امتحانات نهایی دی روزانه",
                                "deadline": "1404/08/01",
                                "executionDate": "1404/08/01",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 23002,
                                "title": "شروع نقل‌وانتقال دانش‌آموزان",
                                "deadline": "1404/08/01",
                                "executionDate": "1404/08/21",
                                "owner": null,
                                "delayDays": "20"
                        },
                        {
                                "id": 23003,
                                "title": "ثبت‌نام مدارس بزرگسالان",
                                "deadline": "1404/11/01",
                                "executionDate": "1404/11/01",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 23004,
                                "title": "پیش ثبت‌نام پایه هفتم نمونه دولتی",
                                "deadline": "1405/02/01",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 23005,
                                "title": "شروع پیش ثبت‌نام پایه اول سال تحصیلی جدید",
                                "deadline": "1405/02/15",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 23006,
                                "title": "پیش ثبت‌نام پایه هفتم",
                                "deadline": "1405/04/01",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 23007,
                                "title": "ثبت‌نام مدارس بزرگسالان و تابستان روزانه",
                                "deadline": "1405/04/01",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 23008,
                                "title": "پیش ثبت‌نام پایه‌های ورودی",
                                "deadline": "1405/04/01",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 23009,
                                "title": "ثبت نام میان پایه ها",
                                "deadline": "1405/04/15",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 23010,
                                "title": "پیش ثبت‌نام پایه دهم",
                                "deadline": "1405/05/01",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 23011,
                                "title": "ثبت‌نام اتباع",
                                "deadline": "1405/05/01",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 24,
                "name": "سرویس خارجی",
                "domain": "دانش آموزی",
                "moavenat": "دانش آموزی",
                "processes": [
                        {
                                "id": 24001,
                                "title": "سرویس ارسال تغییرات دانش‌آموزان، معلمان، مدیران، و گروه درس‌ها به شاد",
                                "deadline": "1404/08/01",
                                "executionDate": "1404/08/01",
                                "owner": null,
                                "delayDays": "0"
                        }
                ]
        },
        {
                "id": 25,
                "name": "جشنواره خوارزمی",
                "domain": "متوسطه",
                "moavenat": "متوسطه",
                "processes": [
                        {
                                "id": 25001,
                                "title": "ثبت نام مرحله مدرسه ای",
                                "deadline": "1404/08/01",
                                "executionDate": "1404/08/07",
                                "owner": null,
                                "delayDays": "6"
                        },
                        {
                                "id": 25002,
                                "title": "داوری مرحله مدرسه ای",
                                "deadline": "1404/11/30",
                                "executionDate": null,
                                "owner": null,
                                "description": "در حال انجام. همچنین بهره بردار درخواستهای جدید برای توسعه مرحله مدرسه ای دارد و شرکت میگوید خارج از قرارداد است.",
                                "delayDays": "4"
                        },
                        {
                                "id": 25003,
                                "title": "داوری مرحله منطقه ای",
                                "deadline": "1404/12/29",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 25004,
                                "title": "داوری مرحله استانی",
                                "deadline": "1405/01/30",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 25005,
                                "title": "مرحله کشوری",
                                "deadline": "1405/04/01",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 26,
                "name": "نماد",
                "domain": "پرورشی",
                "moavenat": "پرورشی",
                "processes": [
                        {
                                "id": 26001,
                                "title": "غربالگری دانش آموزان هفتم تا دوازدهم توسط دانش آموزان",
                                "deadline": "1404/08/11",
                                "executionDate": "1404/08/11",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 26002,
                                "title": "غربالگری دانش آموزان ابتدایی توسط معلمان",
                                "deadline": "1404/09/15",
                                "executionDate": "1404/09/16",
                                "owner": null,
                                "delayDays": "1"
                        },
                        {
                                "id": 26003,
                                "title": "مصاحبه تشخیصی",
                                "deadline": "1404/10/15",
                                "executionDate": null,
                                "owner": "انجام شده",
                                "delayDays": "49"
                        },
                        {
                                "id": 26004,
                                "title": "ارجاعات برون سازمانی",
                                "deadline": "1404/12/30",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 27,
                "name": "برنامه هفتم و سند تحول",
                "domain": "برنامه هفتم",
                "moavenat": "برنامه هفتم",
                "processes": [
                        {
                                "id": 27001,
                                "title": "برنامه ریزی و گزارش اقدامات به وزیر و مجلس (تشکیل منظم جلسات کارگروه به صورت دو هفته یکبار)",
                                "deadline": "1404/08/15",
                                "executionDate": "1404/08/15",
                                "owner": "جلسه ای تشکیل نمیشود.",
                                "description": "جلسه اول با حضور شورای معاونین مرکز تشکیل شد و گامهای اصلاح شده سند تحول به آقای رزاقی ارسال شد.",
                                "delayDays": "0"
                        }
                ]
        },
        {
                "id": 28,
                "name": "هوش مصنوعی",
                "domain": "نامشخص",
                "moavenat": "نامشخص",
                "processes": [
                        {
                                "id": 28001,
                                "title": "تشکیل جلسات کارگروه هوش مصنوعی و پیگیری برنامه تقسیم کار ملی هوش مصنوعی",
                                "deadline": "1404/08/15",
                                "executionDate": "1404/08/15",
                                "owner": null,
                                "description": "استمرار تشکیل جلسات هفتگی",
                                "delayDays": "0"
                        },
                        {
                                "id": 28002,
                                "title": "باتهای پشتیبانی، روابط عمومی، ضمن خدمت و ...",
                                "deadline": "1404/09/01",
                                "executionDate": "1404/09/01",
                                "owner": null,
                                "description": "باتهای پشتیبانی و ضمن خدمت و روابط عمومی پیاده شده و استمرار دارد.",
                                "delayDays": "0"
                        },
                        {
                                "id": 28003,
                                "title": "هدایت تحصیلی",
                                "deadline": "1404/10/15",
                                "executionDate": null,
                                "owner": "انجام نشده. از دستور کار خارج شد.",
                                "description": "این فعالیت به صورت داخلی معاونت آموزش مجازی برای بررسی داده های هدایت تحصیلی تعریف شده بود و بهره بردار بیرونی نداشت. با توجه به مشغولیت آقای فرهادی در امور دیتابیسها و YAM و ESB و سایر موارد، این تسک از دستور کار خارج شد.",
                                "delayDays": "49"
                        }
                ]
        },
        {
                "id": 29,
                "name": "معلم نمونه (اموزشی)",
                "domain": "منابع انسانی",
                "moavenat": "منابع انسانی",
                "processes": [
                        {
                                "id": 29001,
                                "title": "مرحله مدرسه ای",
                                "deadline": "1404/08/19",
                                "executionDate": "1404/08/19",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 29002,
                                "title": "مرحله منطقه ای",
                                "deadline": "1404/09/25",
                                "executionDate": "1404/11/25",
                                "owner": null,
                                "delayDays": "60"
                        },
                        {
                                "id": 29003,
                                "title": "مرحله استانی",
                                "deadline": "1404/10/20",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "44"
                        },
                        {
                                "id": 29004,
                                "title": "مرحله کشوری",
                                "deadline": "1404/11/13",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "21"
                        }
                ]
        },
        {
                "id": 30,
                "name": "معلم نمونه (کارکنان تخصصی)",
                "domain": "منابع انسانی",
                "moavenat": "منابع انسانی",
                "processes": [
                        {
                                "id": 30001,
                                "title": "مرحله منطقه ای",
                                "deadline": "1404/08/19",
                                "executionDate": "1404/08/19",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 30002,
                                "title": "مرحله استانی",
                                "deadline": "1404/10/01",
                                "executionDate": "1404/11/06",
                                "owner": null,
                                "delayDays": "35"
                        },
                        {
                                "id": 30003,
                                "title": "مرحله کشوری",
                                "deadline": "1404/11/01",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "33"
                        }
                ]
        },
        {
                "id": 31,
                "name": "نمودار Data Flow",
                "domain": "معاونین و شرکت",
                "moavenat": "معاونین و شرکت",
                "processes": [
                        {
                                "id": 31001,
                                "title": "ارائه شماتیک Data Flow سامانه های وزارت",
                                "deadline": "1404/08/24",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "100"
                        }
                ]
        },
        {
                "id": 32,
                "name": "ثبت نام جایزه معلم",
                "domain": "دفتر وزارتی",
                "moavenat": "دفتر وزارتی",
                "processes": [
                        {
                                "id": 32001,
                                "title": "ثبت درخواست",
                                "deadline": "1404/08/30",
                                "executionDate": "1404/08/30",
                                "owner": null,
                                "delayDays": "0"
                        }
                ]
        },
        {
                "id": 33,
                "name": "حکمرانی داده مبنا (ماده 107 و نقشه راه دولت هوشمند)",
                "domain": "برنامه هفتم",
                "moavenat": "برنامه هفتم",
                "processes": [
                        {
                                "id": 33001,
                                "title": "پیگیری و اجرای برنامه عملیاتی نظام حکمرانی داده مبنا",
                                "deadline": "1404/09/01",
                                "executionDate": "1404/09/01",
                                "owner": "با امضای وزیر به سازمان اداری استخدامی ارسال شد.",
                                "description": "پیش نویس برنامه برای تصویب به معاونت توسعه ارسال شد",
                                "delayDays": "0"
                        }
                ]
        },
        {
                "id": 34,
                "name": "نمره و کارنامه",
                "domain": "دانش آموزی",
                "moavenat": "دانش آموزی",
                "processes": [
                        {
                                "id": 34001,
                                "title": "ورود نمرات مستمر دانش‌آموزان",
                                "deadline": "1404/09/01",
                                "executionDate": "1404/09/01",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 34002,
                                "title": "شروع درج نمرات امتحانات دی‌ماه",
                                "deadline": "1404/10/01",
                                "executionDate": "1404/10/01",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 34003,
                                "title": "ورود نمرات مستمر دانش‌آموزان",
                                "deadline": "1405/01/15",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 34004,
                                "title": "شروع ورود نتایج امتحانات خردادماه",
                                "deadline": "1405/03/01",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 34005,
                                "title": "درج نمرات دانش‌آموزان تجدیدی خرداد",
                                "deadline": "1405/05/01",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 34006,
                                "title": "درج نمرات دوره تابستان",
                                "deadline": "1405/05/01",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 35,
                "name": "حوزه بندی",
                "domain": "سنجش",
                "moavenat": "سنجش",
                "processes": [
                        {
                                "id": 35001,
                                "title": "ایجاد سال و دوره",
                                "deadline": "1404/09/04",
                                "executionDate": "1404/09/04",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 35002,
                                "title": "انتخاب دروس اقلیت های مذهبی و زبانهای خارجی",
                                "deadline": "1404/09/04",
                                "executionDate": "1404/09/18",
                                "owner": null,
                                "delayDays": "14"
                        },
                        {
                                "id": 35003,
                                "title": "انتقال داده و اطلاعات از سیدا به فاینال",
                                "deadline": "1404/09/18",
                                "executionDate": "1404/09/18",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 35004,
                                "title": "تخصیص داوطلبان به حوزه  ( حوزه بندی ) در سامانه فاینال",
                                "deadline": "1404/09/19",
                                "executionDate": "1404/09/19",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 35005,
                                "title": "تولید شماره صندلی و کارت ورود به جلسه آزمون",
                                "deadline": "1404/09/23",
                                "executionDate": "1404/09/23",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 35006,
                                "title": "ایجاد سال و دوره ( برای سال 1405 )",
                                "deadline": "1404/12/02",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "2"
                        },
                        {
                                "id": 35007,
                                "title": "انتخاب دروس اقلیت های مذهبی و زبانهای خارجی ( برای سال 1405 )",
                                "deadline": "1404/12/02",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "2"
                        },
                        {
                                "id": 35008,
                                "title": "انتقال داده و اطلاعات از سیدا به فاینال",
                                "deadline": "1405/04/25",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 35009,
                                "title": "تخصیص داوطلبان به حوزه  ( حوزه بندی )",
                                "deadline": "1405/04/25",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 36,
                "name": "آزمون المپیاد",
                "domain": "سنجش",
                "moavenat": "سنجش",
                "processes": [
                        {
                                "id": 36001,
                                "title": "تست سامانه ی ثبت نام المپیاد دانش آموزی",
                                "deadline": "1404/09/04",
                                "executionDate": "1404/09/04",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 36002,
                                "title": "فعال سازی سامانه ی ثبت نام المپیاد",
                                "deadline": "1404/09/05",
                                "executionDate": "1404/09/05",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 36003,
                                "title": "گزارش گیری ثبت نام آزمون المپیاد و ارسال برای حوزه بندی در سامانه ی فاینال",
                                "deadline": "1404/09/19",
                                "executionDate": "1404/10/02",
                                "owner": null,
                                "delayDays": "13"
                        },
                        {
                                "id": 36004,
                                "title": "شروع فرایند قطب بندی حوزه های امتحانی آزمون المپیاد",
                                "deadline": "1404/09/26",
                                "executionDate": "1404/10/03",
                                "owner": null,
                                "delayDays": "7"
                        },
                        {
                                "id": 36005,
                                "title": "فعال سازی و شروع فرایند حوزه بندی دانش آموزان ثبت نام شده در المپیاد",
                                "deadline": "1404/10/01",
                                "executionDate": "1404/10/06",
                                "owner": null,
                                "delayDays": "5"
                        },
                        {
                                "id": 36006,
                                "title": "آلبوم های حضور و غیاب و برچسب های صندلی در سامانه ی فاینال برای آزمون المپیاد",
                                "deadline": "1404/10/20",
                                "executionDate": "1404/10/20",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 36007,
                                "title": "فعال سازی کارت ورود به جلسه ی آزمون المپیاد برای دانش آموزان",
                                "deadline": "1404/11/01",
                                "executionDate": "1404/11/04",
                                "owner": null,
                                "delayDays": "3"
                        },
                        {
                                "id": 36008,
                                "title": "اعلام نتایج آزمون المپیاد ( مرحله ی اول )",
                                "deadline": "1404/12/12",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 36009,
                                "title": "فعال سازی ثبت اعتراض برای دانش آموزان پس از مشاهده ی کارنامه المپیاد",
                                "deadline": "1404/12/13",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 36010,
                                "title": "تحویل فایل خروجی اعتراضات ثبت شده در کارنامه ی المپیاد",
                                "deadline": "1404/12/22",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 36011,
                                "title": "اعلام نتایج تجدید نظر در کارنامه ی المپیاد ( کارنامه ی نهایی)",
                                "deadline": "1404/12/23",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 36012,
                                "title": "اعلام نتایج آزمون المپیاد ( مرحله ی دوم )",
                                "deadline": "1405/00/00",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "6"
                        },
                        {
                                "id": 36013,
                                "title": "ثبت اعتراض کارنامه ی المپیاد ( مرحله ی دوم )",
                                "deadline": "1405/00/00",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "6"
                        },
                        {
                                "id": 36014,
                                "title": "اعلام نتایج آزمون المپیاد ( مرحله ی دوم  نهایی)",
                                "deadline": "1405/00/00",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "6"
                        }
                ]
        },
        {
                "id": 37,
                "name": "امنیت",
                "domain": "امنیت",
                "moavenat": "امنیت",
                "processes": [
                        {
                                "id": 37001,
                                "title": "ارائه گزارش حملات رخ داده بر روی سرویسهای وزارت (هفتگی و ماهیانه)",
                                "deadline": "1404/09/07",
                                "executionDate": "1404/09/07",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 37002,
                                "title": "مدیریت  مخاطرات احتمالی وزارت آموزش و پرورش (Risk management) و ارئه برنامه عملیاتی جهت تضمین پایداری سرویس های ارائه شده توسط وزارت",
                                "deadline": "1404/09/29",
                                "executionDate": null,
                                "owner": null,
                                "description": "سند تقدیم می گردد",
                                "delayDays": "65"
                        },
                        {
                                "id": 37003,
                                "title": "تدوین چارچوب بکارگیری حداکثری  ظرفیت بخش خصوصی (تسهیل مشارکت بخش خصوصی) با رویکرد نظارت پسینی",
                                "deadline": "1404/09/29",
                                "executionDate": null,
                                "owner": null,
                                "description": "سند ابتدایی آماده شده است",
                                "delayDays": "65"
                        },
                        {
                                "id": 37004,
                                "title": "تعیین تکلیف سامانه های مورد استفاده در استانها و ارائه راهکار جهت پشتیبانی از آنها",
                                "deadline": "1404/09/29",
                                "executionDate": null,
                                "owner": null,
                                "description": "هنوز به نتیجه ای در این خصوص با مرکز حراست نرسیده ایم",
                                "delayDays": "65"
                        },
                        {
                                "id": 37005,
                                "title": "مدیریت ارائه دسترسی سامانه ها به کاربران درتمام سطوح (بویژه دسترسی فناوری استانها و مناطق)",
                                "deadline": "1404/09/29",
                                "executionDate": null,
                                "owner": null,
                                "description": "هنوز به نتیجه ای در این خصوص با مرکز حراست نرسیده ایم",
                                "delayDays": "65"
                        },
                        {
                                "id": 37006,
                                "title": "عقد قرارداد مدیریت و بهینه‌سازی پایگاه‌های اطلاعاتی وزارت آموزش و پرورش",
                                "deadline": "1404/10/15",
                                "executionDate": null,
                                "owner": null,
                                "description": "شرح خدمات ارسال شده است",
                                "delayDays": "49"
                        },
                        {
                                "id": 37007,
                                "title": "ارائه برنامه عملیاتی کاهش متوسط زمان رسیدگی به رویدادهای امنیتی",
                                "deadline": "1404/10/15",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "49"
                        },
                        {
                                "id": 37008,
                                "title": "تهيه لايسنس فایروال‌های Sophos",
                                "deadline": "1404/11/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "مکاتبه در تاریخ 24/10/1404 انجام شده در حال پیگیری",
                                "delayDays": "33"
                        },
                        {
                                "id": 37009,
                                "title": "تهيه لايسنس فایروال‌های Fortiweb",
                                "deadline": "1405/02/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "درحال پیگیری می باشد"
                        },
                        {
                                "id": 37010,
                                "title": "تهيه لايسنس فایروال‌های Fortigate",
                                "deadline": "1405/02/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "درحال پیگیری می باشد"
                        },
                        {
                                "id": 37011,
                                "title": "تمديد لايسنس PAM360",
                                "deadline": "1405/02/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "108 روز لایسنس دارد"
                        },
                        {
                                "id": 37012,
                                "title": "مناقصه مربوط به مركز عمليات امنيت شبكه (SOC)",
                                "deadline": "1405/04/14",
                                "executionDate": null,
                                "owner": null,
                                "description": "آخر اردیبهشت انجام می شود"
                        },
                        {
                                "id": 37013,
                                "title": "تهيه لايسنس مربوط به سیستم‌های مانيتورينگ FortiAnalyzer",
                                "deadline": "1405/07/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "در زمان مقرر انجام خواهد شد"
                        },
                        {
                                "id": 37014,
                                "title": "نرم‌افزار اسكن آسیب‌پذیری‌های شبكه (Nessus)",
                                "deadline": "1405/07/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "در زمان مقرر انجام خواهد شد"
                        },
                        {
                                "id": 37015,
                                "title": "مناقصه پشتيباني نصب وصله‌های امنيتي (patch Manager Plus)",
                                "deadline": "1405/11/05",
                                "executionDate": null,
                                "owner": null,
                                "description": "در زمان مقرر انجام خواهد شد"
                        },
                        {
                                "id": 37016,
                                "title": "پادویش",
                                "deadline": "1407/08/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "مناقصه سه ساله بسته شده است"
                        }
                ]
        },
        {
                "id": 38,
                "name": "شاهد",
                "domain": "دانش آموزی",
                "moavenat": "دانش آموزی",
                "processes": [
                        {
                                "id": 38001,
                                "title": "راه اندازی سامانه دیپلم افتخار",
                                "deadline": "1404/09/08",
                                "executionDate": "1404/09/23",
                                "owner": null,
                                "delayDays": "15"
                        },
                        {
                                "id": 38002,
                                "title": "پیاده سازی سرویس رزمندگی",
                                "deadline": "1404/09/22",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "72"
                        }
                ]
        },
        {
                "id": 39,
                "name": "کارودانش",
                "domain": "دانش آموزی",
                "moavenat": "دانش آموزی",
                "processes": [
                        {
                                "id": 39001,
                                "title": "فعال سازی سامانه کارآموزی و کارورزی جهت تست",
                                "deadline": "1404/09/09",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "85"
                        },
                        {
                                "id": 39002,
                                "title": "فعال سازی کشوری سامانه کارآموزی و کارورزی",
                                "deadline": "1404/09/16",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "78"
                        },
                        {
                                "id": 39003,
                                "title": "تهیه مستندات عملکردی (Functionality) سیدا جهت استفاده به منظور طراحی Data Model آن",
                                "deadline": "1404/09/30",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "64"
                        }
                ]
        },
        {
                "id": 40,
                "name": "ESB",
                "domain": "دولت الکترونیک",
                "moavenat": "دولت الکترونیک",
                "processes": [
                        {
                                "id": 40001,
                                "title": "سرویس اتصال به درگاه مجوزها برای سازمان ملی تعلیم و تربیت",
                                "deadline": "1404/09/10",
                                "executionDate": "1404/09/10",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 40002,
                                "title": "ارائه سرویس صندوق ذخیره فرهنگیان بر روی GSB",
                                "deadline": "1404/09/20",
                                "executionDate": null,
                                "owner": null,
                                "description": "مستند فنی برای ارائه روی GSB به معاونت آموزش مجازی تحویل داده نشده.",
                                "delayDays": "74"
                        },
                        {
                                "id": 40003,
                                "title": "ارائه سرویس سقف اعتبار به اتما بر روی GSB",
                                "deadline": "1404/09/20",
                                "executionDate": null,
                                "owner": null,
                                "description": "مستند فنی برای ارائه روی GSB به معاونت آموزش مجازی تحویل داده نشده.",
                                "delayDays": "74"
                        },
                        {
                                "id": 40004,
                                "title": "تحویل وب سرویس اطلاعات دانش آموزان برای کمیته امداد",
                                "deadline": "1404/09/30",
                                "executionDate": null,
                                "owner": "انجام نشده",
                                "description": "چندین بار در اتوماسیون به شرکت ارسال شده (رونوشت به حوزه نرم افزار) تا در دستور کار برنامه نویس سیدا قرار بگیرد. بارها از طرف کمیته امداد پیگیری شده. در دی ماه فایل اطلاعات به صورت بالکی تحویل کمیته امداد داده شد.",
                                "delayDays": "64"
                        },
                        {
                                "id": 40005,
                                "title": "تحویل وب سرویس های شاخصهای درخواستی رصدخانه پروژه های ملی",
                                "deadline": "1404/10/15",
                                "executionDate": null,
                                "owner": "در حال پیگیری",
                                "description": "قرار بود آقای فرمانی زمانبندی API را اعلام کند که انجام نشده. با توجه به عدم پاسخگویی لازمست به آقای بیگدلی نامه زده شود. در حال حاضر دسترسی BI به رصدخانه داده شده.",
                                "delayDays": "49"
                        },
                        {
                                "id": 40006,
                                "title": "تحویل وب سرویسهای سازمان برنامه (hrm)",
                                "deadline": "1404/10/30",
                                "executionDate": null,
                                "owner": "انجام نشده.",
                                "description": "در اتوماسیون چند بار به شرکت (رونوشت به معاونت نرم افزار) ارسال شده تا پیاده سازی سرویس در دستور کار سامانه hrm قرار گیرد. در عین حال با توجه به تحویل بالکی اطلاعات به سازمان برنامه، پیگیری از جانب سازمان برنامه نداشته ایم.",
                                "delayDays": "34"
                        },
                        {
                                "id": 40007,
                                "title": "تحویل فایل بالکی فارغ التحصیلان به مرکز آمار ایران (سرشماری ثبتی مبنا)- از طریق سرویس تبادل فایل",
                                "deadline": "1404/12/15",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 40008,
                                "title": "پیک استفاده از سرویسهای ثبت احوال در زمان ثبت نام مدارس و سوابق کنکور اتفاق می افتد و 300هزار سقف روزانه دارد",
                                "deadline": "1405/02/15",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 40009,
                                "title": "پیک استفاده از سرویس شاهددر زمان ثبت نام مدارس و ثبت نام آزمونها  و صدور احکام جدیدالاستخدام اتفاق می افتد و 30 هزار سقف استعلام روزانه دارد",
                                "deadline": "1405/02/15",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 40010,
                                "title": "پیک استفاده از سرویس سامانه املاک و اسکان و کدپستی در زمان ثبت نام مدارس اتفاق می افتد.",
                                "deadline": "1405/02/15",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 41,
                "name": "انتقال اطلاعات  احكام و ابلاغ",
                "domain": "منابع مالی",
                "moavenat": "منابع مالی",
                "processes": [
                        {
                                "id": 41001,
                                "title": "انتقال اطلاعات از سيستم هاي پرسنلي و hrm به سامانه حقوق تحت وب",
                                "deadline": "1404/09/10",
                                "executionDate": "1404/09/10",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 41002,
                                "title": "انتقال اطلاعات از سيستم هاي پرسنلي و hrm به سامانه حقوق تحت وب",
                                "deadline": "1404/10/10",
                                "executionDate": "1404/10/10",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 41003,
                                "title": "انتقال اطلاعات از سيستم هاي پرسنلي و hrm به سامانه حقوق تحت وب",
                                "deadline": "1404/11/10",
                                "executionDate": "1404/11/10",
                                "owner": null,
                                "description": "دستی انجام گرفته ولی بصورت وب سرویس سیستمی انجام نشده",
                                "delayDays": "0"
                        },
                        {
                                "id": 41004,
                                "title": "انتقال اطلاعات از سيستم هاي پرسنلي و hrm به سامانه حقوق تحت وب",
                                "deadline": "1404/12/10",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 42,
                "name": "میزان (تخلفات اداری)",
                "domain": "هیات تخلفات",
                "moavenat": "هیات تخلفات",
                "processes": [
                        {
                                "id": 42001,
                                "title": "رونمایی با حضور وزیر در همایش ملی",
                                "deadline": "1404/09/10",
                                "executionDate": "1404/09/10",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 42002,
                                "title": "راه اندازی کارتابل دیوان اداری و هیات عالی نظارت",
                                "deadline": "1404/10/30",
                                "executionDate": null,
                                "owner": "در حال انجام",
                                "description": "کارتابل دیوان اداری پیاده شده ولی هنوز عملیاتی نشده. کارتابل هیات عالی نظارت در حال انجام است. بهره بردار بخاطر سرعت کند کار و باگهای سامانه راضی نیست. با آقای پویا جلسه گذاشته شد و پیگیر بهبود کار هستند.",
                                "delayDays": "34"
                        }
                ]
        },
        {
                "id": 43,
                "name": "محاسبه حقوق",
                "domain": "منابع مالی",
                "moavenat": "منابع مالی",
                "processes": [
                        {
                                "id": 43001,
                                "title": "تغذيه و تاييد اطلاعات مرتبط با محاسبه حقوق توسط كاربر",
                                "deadline": "1404/09/12",
                                "executionDate": "1404/09/12",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 43002,
                                "title": "تغذيه و تاييد اطلاعات مرتبط با محاسبه حقوق توسط كاربر",
                                "deadline": "1404/10/11",
                                "executionDate": "1404/10/11",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 43003,
                                "title": "تغذيه و تاييد اطلاعات مرتبط با محاسبه حقوق توسط كاربر",
                                "deadline": "1404/11/11",
                                "executionDate": "1404/11/11",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 43004,
                                "title": "تغذيه و تاييد اطلاعات مرتبط با محاسبه حقوق توسط كاربر",
                                "deadline": "1404/12/11",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 44,
                "name": "کمیته دولت الکترونیک",
                "domain": "همه حوزه ها و استانها",
                "moavenat": "همه حوزه ها و استانها",
                "processes": [
                        {
                                "id": 44001,
                                "title": "تشکیل منظم جلسات کمیته به صورت ماهی یکبار",
                                "deadline": "1404/09/15",
                                "executionDate": "1404/09/25",
                                "owner": null,
                                "delayDays": "10"
                        }
                ]
        },
        {
                "id": 45,
                "name": "اردو",
                "domain": "پرورشی",
                "moavenat": "پرورشی",
                "processes": [
                        {
                                "id": 45001,
                                "title": "رونمایی با حضور وزیر محترم",
                                "deadline": "1404/09/15",
                                "executionDate": null,
                                "owner": "به پرورشی تحویل داده شده ولی جلسه رونمایی گذاشته نشد.",
                                "description": "تایید آقای ملکی اخذ شد. به موازات اصلاحات جزئی بر روی سامانه خواسته شد که در جلسات کنترل پروژه در حال انجام است",
                                "delayDays": "79"
                        },
                        {
                                "id": 45002,
                                "title": "استقرار و پشتیبانی",
                                "deadline": "1404/10/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "آمادگی استقرار سامانه وجود دارد.  به موازات آن جلسات کنترل پروژه برای تغییرات مدنظر معاونت پرورشی در حال برگزاری است.",
                                "delayDays": "63"
                        },
                        {
                                "id": 45003,
                                "title": "سرویس اتصال به پلیس راهور برای معاینه فنی و گواهی سلامت راننده",
                                "deadline": "1405/01/20",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 46,
                "name": "هیات های دانش آموزی",
                "domain": "پرورشی",
                "moavenat": "پرورشی",
                "processes": [
                        {
                                "id": 46001,
                                "title": "ثبت نام جهت عضویت در هیات های دانش آموزی",
                                "deadline": "1404/09/15",
                                "executionDate": null,
                                "owner": null,
                                "description": "در حال توسعه",
                                "delayDays": "79"
                        }
                ]
        },
        {
                "id": 47,
                "name": "برگزاری آزمون",
                "domain": "سنجش",
                "moavenat": "سنجش",
                "processes": [
                        {
                                "id": 47001,
                                "title": "متناسب سازی نرم افزار طراحی و شروع سال دوره سامانه قلم",
                                "deadline": "1404/09/15",
                                "executionDate": "1404/09/15",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 47002,
                                "title": "تشکیل پایگاه اطلاعاتی مراکز آزمون سامانه قلم",
                                "deadline": "1404/09/15",
                                "executionDate": "1404/09/19",
                                "owner": null,
                                "delayDays": "4"
                        },
                        {
                                "id": 47003,
                                "title": "تنظیمات سامانه قلم جهت اجرای آزمون",
                                "deadline": "1404/09/19",
                                "executionDate": "1404/09/19",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 47004,
                                "title": "اجرای آزمایشی مراحل آزمون نهایی ( مانور )",
                                "deadline": "1404/09/23",
                                "executionDate": "1404/09/23",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 47005,
                                "title": "دریافت اقلام حوزه اجرا از سامانه چاپ پاسخبرگ شخصی برای هر شرکت کننده",
                                "deadline": "1404/09/25",
                                "executionDate": "1404/10/02",
                                "owner": null,
                                "delayDays": "7"
                        },
                        {
                                "id": 47006,
                                "title": "ارسال فایل پاسخبرگ ها و سوالات رمز شده",
                                "deadline": "1404/09/28",
                                "executionDate": "1404/09/28",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 47007,
                                "title": "متناسب سازی نرم افزار طراحی و شروع سال دوره",
                                "deadline": "1405/04/25",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 48,
                "name": "ثبت و صدور ابلاغ عوامل اجرایی",
                "domain": "سنجش",
                "moavenat": "سنجش",
                "processes": [
                        {
                                "id": 48001,
                                "title": "درج ابلاغ الکترونیک عوامل اجرایی و مدیریت الکترونیک جبران خدمت عوامل در سامانه فاینال ( مالی )",
                                "deadline": "1404/09/15",
                                "executionDate": "1404/01/03",
                                "owner": null
                        },
                        {
                                "id": 48002,
                                "title": "درج ابلاغ الکترونیک عوامل اجرایی و مدیریت الکترونیک جبران خدمت عوامل در سامانه ( سامانه مالی )",
                                "deadline": "1405/02/15",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 48003,
                                "title": "درج ابلاغ الکترونیک عوامل اجرایی و مدیریت الکترونیک جبران خدمت عوامل در سامانه ( سامانه مالی )",
                                "deadline": "1405/05/15",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 49,
                "name": "شرح خدمات",
                "domain": "نامشخص",
                "moavenat": "نامشخص",
                "processes": [
                        {
                                "id": 49001,
                                "title": "شرح خدمات ناظر و مشاور",
                                "deadline": "1404/09/15",
                                "executionDate": "1404/10/04",
                                "owner": null,
                                "description": "انجام شده و در تاریخ 1 اسفند برای اعلام نظر به مرکز حراست ارسال شد.",
                                "delayDays": "19"
                        }
                ]
        },
        {
                "id": 50,
                "name": "درخواست وجه",
                "domain": "منابع مالی",
                "moavenat": "منابع مالی",
                "processes": [
                        {
                                "id": 50001,
                                "title": "ايجاد و تاييد فرم درخواست وجه و تجميع آن درسامانه حقوق و دستمزد",
                                "deadline": "1404/09/17",
                                "executionDate": "1404/09/17",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 50002,
                                "title": "ايجاد و تاييد فرم درخواست وجه و تجميع آن",
                                "deadline": "1404/10/15",
                                "executionDate": "1404/10/15",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 50003,
                                "title": "ايجاد و تاييد فرم درخواست وجه و تجميع آن",
                                "deadline": "1404/11/15",
                                "executionDate": "1404/11/15",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 50004,
                                "title": "ايجاد و تاييد فرم درخواست وجه و تجميع آن",
                                "deadline": "1404/12/15",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 51,
                "name": "شبکه و مرکز داده",
                "domain": "شبکه و مرکز داده",
                "moavenat": "شبکه و مرکز داده",
                "processes": [
                        {
                                "id": 51001,
                                "title": "پیگیری امضای تفاهم‌نامه با مخابرات",
                                "deadline": "1404/09/17",
                                "executionDate": "1404/09/17",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 51002,
                                "title": "پیگیری اجرای تفاهم‌نامه با مخابرات",
                                "deadline": "1404/09/30",
                                "executionDate": null,
                                "owner": null,
                                "description": "انجام شده است",
                                "delayDays": "64"
                        },
                        {
                                "id": 51003,
                                "title": "تهيه لايسنس مربوط به سیستم‌های مانيتورينگ NOC FireWall Analyzer",
                                "deadline": "1404/11/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "تمدید یکساله شده است",
                                "delayDays": "33"
                        },
                        {
                                "id": 51004,
                                "title": "تهيه لايسنس مربوط به سیستم‌های مانيتورينگ NOC EventLog Analyzer",
                                "deadline": "1404/11/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "تمدید یکساله شده است",
                                "delayDays": "33"
                        },
                        {
                                "id": 51005,
                                "title": "تهيه لايسنس مربوط به سیستم‌های مانيتورينگ NOC Fast View",
                                "deadline": "1404/11/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "نیاز به بررسی می باشد",
                                "delayDays": "33"
                        },
                        {
                                "id": 51006,
                                "title": "تهيه لايسنس مربوط به سیستم‌های مانيتورينگ NOC NCM(network configuration manager (",
                                "deadline": "1404/11/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "تمدید یکساله شده است",
                                "delayDays": "33"
                        },
                        {
                                "id": 51007,
                                "title": "تهيه لايسنس مربوط به سیستم‌های مانيتورينگ NOC AD audit",
                                "deadline": "1404/11/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "به دلیل حذف اکتیو دایرکتوری حذف گردید",
                                "delayDays": "33"
                        },
                        {
                                "id": 51008,
                                "title": "مناقصه خريد تجهيزات سروري موردنیاز سالیانه",
                                "deadline": "1404/12/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "مکاتبه شده است منتظر تامین منابع می باشد",
                                "delayDays": "3"
                        },
                        {
                                "id": 51009,
                                "title": "مناقصه پشتيباني ابر مركز داده (امسال اجرايي و سال آينده پشتيباني)",
                                "deadline": "1404/12/25",
                                "executionDate": null,
                                "owner": null,
                                "description": "مکاتبه شده است منتظر تامین منابع می باشد (با دو شرکت جلسه هم گذاشته شده است)"
                        },
                        {
                                "id": 51010,
                                "title": "ابری سازی مرکز داده وزارت آموزش و پرورش",
                                "deadline": "1404/12/28",
                                "executionDate": null,
                                "owner": null,
                                "description": "مکاتبه شده است منتظر تامین منابع می باشد (با دو شرکت جلسه هم گذاشته شده است)"
                        },
                        {
                                "id": 51011,
                                "title": "مناقصه پشتيباني مركز داده",
                                "deadline": "1405/01/31",
                                "executionDate": null,
                                "owner": null,
                                "description": "مکاتبه با مرکز حراست جهت تایید انجام شده است"
                        },
                        {
                                "id": 51012,
                                "title": "مناقصه تأمین اينترنت حوزه ستاد",
                                "deadline": "1405/03/14",
                                "executionDate": null,
                                "owner": null,
                                "description": "مکاتبه انجام شده است ودر حال پیگیری می باشد"
                        },
                        {
                                "id": 51013,
                                "title": "مناقصه خريد تجهيزات سروري موردنیاز سالیانه",
                                "deadline": "1405/06/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "درخواست تامین اعتبار شده است"
                        },
                        {
                                "id": 51014,
                                "title": "تمدید اعتبار دامنه shad.ir",
                                "deadline": "1405/06/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "در زمان مقرر انجام خواهد شد"
                        },
                        {
                                "id": 51015,
                                "title": "تمديد گواهي ديجيتال براي دامنه‌های medu.gov.ir",
                                "deadline": "1405/06/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "در زمان مقرر انجام خواهد شد"
                        },
                        {
                                "id": 51016,
                                "title": "تمديد گواهي ديجيتال براي دامنه‌های medu.ir",
                                "deadline": "1405/06/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "در زمان مقرر انجام خواهد شد"
                        },
                        {
                                "id": 51017,
                                "title": "تهيه لايسنس مربوط به سیستم‌های مانيتورينگ NOC OPManager -AppManager",
                                "deadline": "1405/07/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "در زمان مقرر انجام خواهد شد"
                        },
                        {
                                "id": 51018,
                                "title": "نرم‌افزار مدیریت و مانیتورینگ رایانه‌های شبكه محلي (Endpoint Central)",
                                "deadline": "1405/07/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "در زمان مقرر انجام خواهد شد"
                        },
                        {
                                "id": 51019,
                                "title": "نرم‌افزار Mail سرور (smarter Mail)",
                                "deadline": "1405/08/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "در زمان مقرر انجام خواهد شد"
                        },
                        {
                                "id": 51020,
                                "title": "مناقصه خريد تجهيزات سروري موردنیاز سالیانه",
                                "deadline": "1405/12/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "مکاتبه و شرح خدمات ارسال شده است"
                        },
                        {
                                "id": 51021,
                                "title": "تمديد اعتبار دامنه‌ medu.gov.ir",
                                "deadline": "1409/03/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "در زمان مقرر انجام خواهد شد"
                        },
                        {
                                "id": 51022,
                                "title": "تمديد اعتبار دامنه medu.ir",
                                "deadline": "1409/06/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "در زمان مقرر انجام خواهد شد"
                        }
                ]
        },
        {
                "id": 52,
                "name": "سخت افزار، شبکه و مرکز داده و امنیت",
                "domain": "سخت افزار، شبکه و مرکز داده و امنیت",
                "moavenat": "سخت افزار، شبکه و مرکز داده و امنیت",
                "processes": [
                        {
                                "id": 52001,
                                "title": "تدوین تقویم اجرایی فناوری اطلاعات و ارتباطات",
                                "deadline": "1404/09/18",
                                "executionDate": null,
                                "owner": null,
                                "description": "انجام شده است (به محض نهایی شدن تقدیم می گردد)",
                                "delayDays": "76"
                        }
                ]
        },
        {
                "id": 53,
                "name": "مشاهده و تایید سوابق تحصیلی",
                "domain": "سنجش",
                "moavenat": "سنجش",
                "processes": [
                        {
                                "id": 53001,
                                "title": "مشاهده و تایید سوابق تحصیلی دانش آموزان",
                                "deadline": "1404/09/19",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "75"
                        },
                        {
                                "id": 53002,
                                "title": "ثبت درخواست بررسی نمرات",
                                "deadline": "1404/09/19",
                                "executionDate": "1404/09/19",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 53003,
                                "title": "ثبت نام ایجاد و ترمیم سابقه تحصیلی",
                                "deadline": "1404/09/25",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "69"
                        },
                        {
                                "id": 53004,
                                "title": "محاسبه نمره کل سوابق تحصیلی",
                                "deadline": "1405/04/31",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 53005,
                                "title": "ارسال نمره کل سابقه تحصیلی به سازمان سنجش",
                                "deadline": "1405/04/31",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 53006,
                                "title": "ارسال معدل داوطلبان ( صرفا سوابق تحصیلی )",
                                "deadline": "1405/06/15",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 54,
                "name": "نمایه رشدی تربیتی (بند ت ماده 89)",
                "domain": "برنامه هفتم",
                "moavenat": "برنامه هفتم",
                "processes": [
                        {
                                "id": 54001,
                                "title": "مشاهده نمایه توسط دانش آموز",
                                "deadline": "1404/09/20",
                                "executionDate": null,
                                "owner": "در حال انجام",
                                "description": "APIهای لازم در سامانه  های  متصل به نمایه پیاده سازی شده. اتصال به مای مدیو در حال انجام است.",
                                "delayDays": "74"
                        }
                ]
        },
        {
                "id": 55,
                "name": "سامانه جامع نوسازی",
                "domain": "نوسازی",
                "moavenat": "نوسازی",
                "processes": [
                        {
                                "id": 55001,
                                "title": "زیر سامانه نظارت",
                                "deadline": "1404/09/20",
                                "executionDate": "1404/11/01",
                                "owner": null,
                                "description": "فرم نظارت میدانی بر پیشرفت پروژه های نهضت عدالت در سامانه پیاده سازی و به بهره بردار تحویل داده شده است.",
                                "delayDays": "41"
                        },
                        {
                                "id": 55002,
                                "title": "زیر سامانه تجهیزات",
                                "deadline": "1404/10/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "فرم تجهیزات در زیرساخت سامانه مدارس سنگی پیاده شده.  ولی عملیاتی نشده و برنامه زمانی نوسازی برای استفاده از آن مشخص نیست.",
                                "delayDays": "63"
                        }
                ]
        },
        {
                "id": 56,
                "name": "اولویت بندی سامانه ها در 5 دسته",
                "domain": "امنیت",
                "moavenat": "امنیت",
                "processes": [
                        {
                                "id": 56001,
                                "title": "ارائه نتیجه جلسات با شرکت در خصوص اولویت بندی سامانه ها در 5 دسته و در نظر گرفتن تمهیدات امنیتی لازم برای هر دسته",
                                "deadline": "1404/09/20",
                                "executionDate": null,
                                "owner": null,
                                "description": "مستندات دریافت شده است و برای جمع بندی نهایی به معاونین جهت مشخص کردن سامانه های خود ارسال شده است تا تقویم اجرایی دریافت نسبت به تقویم اجرایی اولویت بندی زمانی تقدیم گردد",
                                "delayDays": "74"
                        }
                ]
        },
        {
                "id": 57,
                "name": "برنامه Backup",
                "domain": "امنیت",
                "moavenat": "امنیت",
                "processes": [
                        {
                                "id": 57001,
                                "title": "ارائه برنامه Backup سامانه ها",
                                "deadline": "1404/09/20",
                                "executionDate": null,
                                "owner": null,
                                "description": "سند آماده شده است",
                                "delayDays": "74"
                        }
                ]
        },
        {
                "id": 58,
                "name": "ارائه وضعیت مطلوب معماری سامانه ها",
                "domain": "معاونین",
                "moavenat": "معاونین",
                "processes": [
                        {
                                "id": 58001,
                                "title": "ارائه وضعیت مطلوب معماری سامانه ها",
                                "deadline": "1404/09/20",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "74"
                        }
                ]
        },
        {
                "id": 59,
                "name": "فارغ التحصیلی",
                "domain": "سنجش",
                "moavenat": "سنجش",
                "processes": [
                        {
                                "id": 59001,
                                "title": "اجرایی شدن ورود از my و دسترسی براساس hrm",
                                "deadline": "1404/09/22",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "72"
                        }
                ]
        },
        {
                "id": 60,
                "name": "بدون عنوان",
                "domain": "نامشخص",
                "moavenat": "نامشخص",
                "processes": [
                        {
                                "id": 60001,
                                "title": "پیگیری ایجاد بسته مستقل از Soha جهت مدیریت شرایط بحرانی",
                                "deadline": "1404/09/25",
                                "executionDate": null,
                                "owner": "انجام شده",
                                "description": "امکان دسترسی به سیدا و hrm مستقل از سرور سها ایجاد شده. دیتابیس دسترسیها به صورت آفلاین است. سرور تحویل آقای پورعاشوری است و در مواقع مورد نیاز میتوانند سوییچ کنند.",
                                "delayDays": "69"
                        },
                        {
                                "id": 60002,
                                "title": "تکمیل پروژه اجتماعات یادگیری",
                                "deadline": "1404/09/30",
                                "executionDate": null,
                                "owner": null,
                                "description": "در تاریخ 21 بهمن دسترسی به معاونت ابتدایی تحویل داده شد، در حال بررسی بهره بردار و رفع باگ",
                                "delayDays": "64"
                        },
                        {
                                "id": 60003,
                                "title": "پیگیری تصویب و ارسال برنامه عملیاتی نظام حکمرانی داده مبنا",
                                "deadline": "1404/09/30",
                                "executionDate": null,
                                "owner": null,
                                "description": "انجام شده و با نامه به اداری استخدامی ارسال شده. باید مجددا با امضای زنده وزیر ارسال شود.",
                                "delayDays": "64"
                        },
                        {
                                "id": 60004,
                                "title": "پیگیری تکمیل سامانه برنامه ریزی",
                                "deadline": "1404/10/20",
                                "executionDate": null,
                                "owner": "در حال پیگیری",
                                "description": "رفع خطاهای برنامه ریزی در حال انجام است. وضعیت پشتیبانی سامانه مناسب نیست و باید نفر جایگزین توسط شرکت معرفی شود. درباره نحوه اجرای فرمهای نقشه راه جمع بندی حاصل نشده. برنامه اصلاح نظام اداری هم درخواست شده در سامانه برنامه ریزی قرار گیرد.",
                                "delayDays": "44"
                        },
                        {
                                "id": 60005,
                                "title": "تغییر گرافیک سامانه My (درگاه خدمات یکپارچه آوپ)",
                                "deadline": null,
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 61,
                "name": "مشاهده و تایید سوابق تحصیلی",
                "domain": "نامشخص",
                "moavenat": "نامشخص",
                "processes": [
                        {
                                "id": 61001,
                                "title": "مشاهده و تایید سوابق تحصیلی غیر دانش آموزان",
                                "deadline": "1404/09/26",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "68"
                        }
                ]
        },
        {
                "id": 62,
                "name": "سخت افزار، شبکه و مرکز داده",
                "domain": "سخت افزار، شبکه و مرکز داده",
                "moavenat": "سخت افزار، شبکه و مرکز داده",
                "processes": [
                        {
                                "id": 62001,
                                "title": "ارائه گزارش وضع موجود سخت افزار، شبکه و مرکز داده وزارت و برنامه عملیاتی جهت نیل به وضعیت مطلوب",
                                "deadline": "1404/09/26",
                                "executionDate": null,
                                "owner": null,
                                "description": "مستندات آماده شده است",
                                "delayDays": "68"
                        }
                ]
        },
        {
                "id": 63,
                "name": "مدیریت",
                "domain": "مدیریت",
                "moavenat": "مدیریت",
                "processes": [
                        {
                                "id": 63001,
                                "title": "مدیریت برگزاری گردهمایی روسای فناوری اطلاعات استانها در آذرماه ۱۴۰۴",
                                "deadline": "1404/09/26",
                                "executionDate": null,
                                "owner": "انجام شده",
                                "delayDays": "68"
                        }
                ]
        },
        {
                "id": 64,
                "name": "نرم افزار",
                "domain": "نرم افزار",
                "moavenat": "نرم افزار",
                "processes": [
                        {
                                "id": 64001,
                                "title": "مدیریت و پیگیری جهت تکمیل گزارش نظارت بر قرارداد سامانه‌های نرم افزاری وزارت آموزش و پرورش",
                                "deadline": "1404/09/29",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "65"
                        },
                        {
                                "id": 64002,
                                "title": "تدوین و ارائه RFP سامانه‌های نرم افزاری وزارت آموزش و پرورش",
                                "deadline": "1404/10/29",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "35"
                        }
                ]
        },
        {
                "id": 65,
                "name": "پاسخ سازمان بازرسی در خصوص اینترنت اشیاء",
                "domain": "نامشخص",
                "moavenat": "نامشخص",
                "processes": [
                        {
                                "id": 65001,
                                "title": "پاسخ سازمان بازرسی در خصوص اینترنت اشیاء",
                                "deadline": "1404/09/29",
                                "executionDate": "1404/10/12",
                                "owner": "انجام شده.",
                                "description": "ارسال شد.",
                                "delayDays": "13"
                        }
                ]
        },
        {
                "id": 66,
                "name": "رسا (BI)",
                "domain": "آمار",
                "moavenat": "آمار",
                "processes": [
                        {
                                "id": 66001,
                                "title": "پیاده سازی شاخصهای رصد و پایش پروژه های ملی",
                                "deadline": "1404/09/30",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "64"
                        },
                        {
                                "id": 66002,
                                "title": "دریافت شاخصهای ارزیابی شهید رجایی",
                                "deadline": "1404/12/01",
                                "executionDate": null,
                                "owner": "انجام شده",
                                "description": "موارد مرتبط با شاخصهای شهید رجایی در رسا وجود دارد و در اختیار ارزیاب اداری استخدامی هست. درباره شاخص معدل متوسطه اختلاف نظر بین حوزه ارزیابی و متوسطه است و قرار شد دسترسی گزارش فاینال نیز به درخواست متوسطه در اختیار اداری استخدامی قرار بگیرد. فیدبک دیگری درباره شاخصهای شهید رجایی (داده های ثبتی) نداشتیم.",
                                "delayDays": "3"
                        },
                        {
                                "id": 66003,
                                "title": "پیاده سازی شاخصهای مصوبه 1050 شورای عالی",
                                "deadline": "1404/12/29",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 67,
                "name": "واحد سازمانی (HRM)",
                "domain": "نوسازی",
                "moavenat": "نوسازی",
                "processes": [
                        {
                                "id": 67001,
                                "title": "اتصال کد فضا به کد واحد سازمانی",
                                "deadline": "1404/09/30",
                                "executionDate": null,
                                "owner": "انجام شده",
                                "description": "در سامانه hrm و توسط آقای علی حبیبی انجام می شود. روز یکشنبه مورخ 3 اسفند جلسه بررسی شیوه نامه نوسازی هماهنگ شده.",
                                "delayDays": "64"
                        },
                        {
                                "id": 67002,
                                "title": "تعیین تکلیف فضاهای بلااستفاده",
                                "deadline": "1404/09/30",
                                "executionDate": null,
                                "owner": "انجام شده",
                                "description": "در سامانه hrm و توسط آقای علی حبیبی انجام می شود. روز یکشنبه مورخ 3 اسفند جلسه بررسی شیوه نامه نوسازی هماهنگ شده.",
                                "delayDays": "64"
                        }
                ]
        },
        {
                "id": 68,
                "name": "ارسال اطلاعات",
                "domain": "منابع مالی",
                "moavenat": "منابع مالی",
                "processes": [
                        {
                                "id": 68001,
                                "title": "سينا فيش - صندوق ذخيره- دانشگاه فرهنگيان- اتما- ليزينگ",
                                "deadline": "1404/09/30",
                                "executionDate": "1404/09/30",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 68002,
                                "title": "سينا فيش - صندوق ذخيره- دانشگاه فرهنگيان- اتما- ليزينگ",
                                "deadline": "1404/10/30",
                                "executionDate": "1404/10/30",
                                "owner": null,
                                "description": "دستی انجام گرفته ولی بصورت وب سرویس سیستمی انجام نشده",
                                "delayDays": "14041030"
                        },
                        {
                                "id": 68003,
                                "title": "سينا فيش - صندوق ذخيره- دانشگاه فرهنگيان- اتما- ليزينگ",
                                "deadline": "1404/11/30",
                                "executionDate": "1404/12/04",
                                "owner": null,
                                "delayDays": "4"
                        },
                        {
                                "id": 68004,
                                "title": "سينا فيش - صندوق ذخيره- دانشگاه فرهنگيان- اتما- ليزينگ",
                                "deadline": "1404/12/30",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 69,
                "name": "بروز رساني مانده وام و پس انداز  و توليد فيش حقوقي",
                "domain": "منابع مالی",
                "moavenat": "منابع مالی",
                "processes": [
                        {
                                "id": 69001,
                                "title": "بروز رساني مانده وام و پس انداز  و توليد فيش حقوقي",
                                "deadline": "1404/09/30",
                                "executionDate": "1404/09/30",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 69002,
                                "title": "بروز رساني مانده وام و پس انداز  و توليد فيش حقوقي",
                                "deadline": "1404/10/30",
                                "executionDate": "1404/11/02",
                                "owner": null,
                                "description": "دستی انجام گرفته ولی بصورت وب سرویس سیستمی انجام نشده",
                                "delayDays": "2"
                        },
                        {
                                "id": 69003,
                                "title": "بروز رساني مانده وام و پس انداز  و توليد فيش حقوقي",
                                "deadline": "1404/11/30",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "4"
                        },
                        {
                                "id": 69004,
                                "title": "بروز رساني مانده وام و پس انداز  و توليد فيش حقوقي",
                                "deadline": "1404/12/30",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 70,
                "name": "فاینال",
                "domain": "دانش آموزی",
                "moavenat": "دانش آموزی",
                "processes": [
                        {
                                "id": 70001,
                                "title": "بررسی دلیل تغییرات نمرات فاینال و ارائه گزارش اقدامات انجام شده",
                                "deadline": "1404/09/30",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "64"
                        },
                        {
                                "id": 70002,
                                "title": "رفع مشکل امنیتی سامانه فاینال",
                                "deadline": "1404/10/07",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "57"
                        }
                ]
        },
        {
                "id": 71,
                "name": "جشنواره نوآوری در تدریس معلمان ابتدایی",
                "domain": "ابتدایی",
                "moavenat": "ابتدایی",
                "processes": [
                        {
                                "id": 71001,
                                "title": "شروع جشنواره",
                                "deadline": "1404/10/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "در بستر ltms  آقای محمدی در حال انجام است.",
                                "delayDays": "63"
                        }
                ]
        },
        {
                "id": 72,
                "name": "سامانه های تربیت بدنی و سلامت (نشاط)",
                "domain": "تربیت بدنی",
                "moavenat": "تربیت بدنی",
                "processes": [
                        {
                                "id": 72001,
                                "title": "شناسنامه سلامت",
                                "deadline": "1404/10/01",
                                "executionDate": null,
                                "owner": "در حال توسعه",
                                "description": "در حال توسعه و اجرای فرمها و فرایندها مطابق اولویتهای اعلامی نمایندگان تربیت بدنی. با نظارت همکاران دفتر سلامت و تربیت بدنی جلسات کنترل پروژه هفتگی برگزار می شود و فیدبکی در خصوص مشکل یا تاخیر در پروژه از بهره برداران نداشته ایم.",
                                "delayDays": "63"
                        },
                        {
                                "id": 72002,
                                "title": "اماکن ورزشی",
                                "deadline": "1404/10/15",
                                "executionDate": null,
                                "owner": "در حال توسعه",
                                "description": "در حال توسعه و اجرای فرمها و فرایندها مطابق اولویتهای اعلامی نمایندگان تربیت بدنی. با نظارت همکاران دفتر سلامت و تربیت بدنی جلسات کنترل پروژه هفتگی برگزار می شود و فیدبکی در خصوص مشکل یا تاخیر در پروژه از بهره برداران نداشته ایم.",
                                "delayDays": "49"
                        },
                        {
                                "id": 72003,
                                "title": "المپیاد ورزشی",
                                "deadline": "1404/10/30",
                                "executionDate": null,
                                "owner": "انجام شده",
                                "delayDays": "34"
                        }
                ]
        },
        {
                "id": 73,
                "name": "سامانه برنامه ریزی",
                "domain": "دفتر بودجه",
                "moavenat": "دفتر بودجه",
                "processes": [
                        {
                                "id": 73001,
                                "title": "پیاده سازی فرمهای مربوط به نقشه راه سند تحول",
                                "deadline": "1404/10/01",
                                "executionDate": "1404/10/06",
                                "owner": null,
                                "description": "رفع خطاهای برنامه ریزی در حال انجام است. وضعیت پشتیبانی سامانه مناسب نیست و باید نفر جایگزین توسط شرکت معرفی شود. درباره نحوه اجرای فرمهای نقشه راه جمع بندی حاصل نشده.",
                                "delayDays": "5"
                        },
                        {
                                "id": 73002,
                                "title": "ایجاد داشبورد پیشرفت پروژه ها",
                                "deadline": "1404/11/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "در سامانه رسا انجام شده. ولی نیازمند جلسه مشترک با آقای محمدی و رفع ابهامات است.",
                                "delayDays": "33"
                        }
                ]
        },
        {
                "id": 74,
                "name": "مای مدیو",
                "domain": "نامشخص",
                "moavenat": "نامشخص",
                "processes": [
                        {
                                "id": 74001,
                                "title": "راه اندازی صفحه سبک جایگزین",
                                "deadline": "1404/10/01",
                                "executionDate": null,
                                "owner": "؟",
                                "description": "هوشمندسازی چینش آیکنها بر اساس میزان کلیک هر دسته از کاربران انجام شده.",
                                "delayDays": "63"
                        },
                        {
                                "id": 74002,
                                "title": "تغییر گرافیک مای مدیو",
                                "deadline": "1404/11/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "انجام نشده",
                                "delayDays": "33"
                        }
                ]
        },
        {
                "id": 75,
                "name": "پروفایل معلم",
                "domain": "منابع انسانی",
                "moavenat": "منابع انسانی",
                "processes": [
                        {
                                "id": 75001,
                                "title": "سامانه پروفایل معلم",
                                "deadline": "1404/10/07",
                                "executionDate": "1404/10/15",
                                "owner": null,
                                "description": "توسط شرکت ایزایران انجام نشده",
                                "delayDays": "8"
                        }
                ]
        },
        {
                "id": 76,
                "name": "سامانه سینا",
                "domain": "نامشخص",
                "moavenat": "نامشخص",
                "processes": [
                        {
                                "id": 76001,
                                "title": "راه اندازی سرویس سینافیش ورژن 3",
                                "deadline": "1404/10/09",
                                "executionDate": null,
                                "owner": "مستندفنی به شرکت تحویل شده. در جریان پیاده سازی در سامانه نیستیم.",
                                "delayDays": "55"
                        },
                        {
                                "id": 76002,
                                "title": "ارسال اطلاعات سیناحکم",
                                "deadline": "1404/10/14",
                                "executionDate": "1404/10/14",
                                "owner": null,
                                "delayDays": "0"
                        },
                        {
                                "id": 76003,
                                "title": "تست سرویس سینافیش ورژن 3",
                                "deadline": "1404/10/20",
                                "executionDate": "1404/11/06",
                                "owner": null,
                                "delayDays": "16"
                        }
                ]
        },
        {
                "id": 77,
                "name": "رتبه بندی",
                "domain": "منابع انسانی",
                "moavenat": "منابع انسانی",
                "processes": [
                        {
                                "id": 77001,
                                "title": "ارتقا رتبه بندی",
                                "deadline": "1404/10/10",
                                "executionDate": null,
                                "owner": null,
                                "description": "توسط شرکت ایزایران انجام نشده",
                                "delayDays": "54"
                        },
                        {
                                "id": 77002,
                                "title": "تشکیل پرونده",
                                "deadline": "1404/10/10",
                                "executionDate": "1404/11/01",
                                "owner": null,
                                "description": "توسط شرکت ایزایران انجام نشده",
                                "delayDays": "21"
                        },
                        {
                                "id": 77003,
                                "title": "فاقدین رتبه بندی",
                                "deadline": "1404/10/10",
                                "executionDate": "1404/11/01",
                                "owner": null,
                                "description": "توسط شرکت ایزایران انجام نشده",
                                "delayDays": "21"
                        },
                        {
                                "id": 77004,
                                "title": "اعتراض به رتبه",
                                "deadline": "1404/10/10",
                                "executionDate": "1404/11/01",
                                "owner": null,
                                "delayDays": "21"
                        }
                ]
        },
        {
                "id": 78,
                "name": "سامانه جدید کارت پرسنلی",
                "domain": "منابع انسانی",
                "moavenat": "منابع انسانی",
                "processes": [
                        {
                                "id": 78001,
                                "title": "سامانه جدید کارت پرسنلی",
                                "deadline": "1404/10/10",
                                "executionDate": null,
                                "owner": null,
                                "description": "سامانه جدید هنوز انجام نشده است.",
                                "delayDays": "54"
                        }
                ]
        },
        {
                "id": 79,
                "name": "اعلام نتیجه",
                "domain": "سنجش",
                "moavenat": "سنجش",
                "processes": [
                        {
                                "id": 79001,
                                "title": "اعلام نتایج اولیه در سامانه و اطلاع رسانی عمومی",
                                "deadline": "1404/10/10",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "54"
                        },
                        {
                                "id": 79002,
                                "title": "انتقال داده های آزمون ( مشخصات تحصیلی و نمرات ) به سیدا",
                                "deadline": "1404/10/15",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "49"
                        },
                        {
                                "id": 79003,
                                "title": "دریافت درخواست تجدید نظر در نمره گذاری پاسخبرگ ها  ( ثبت اعتراض )",
                                "deadline": "1404/10/20",
                                "executionDate": "1404/10/27",
                                "owner": null,
                                "delayDays": "7"
                        },
                        {
                                "id": 79004,
                                "title": "رسیدگی به درخواست های تجدید نظر و اعلام نتایج نهایی در سامانه",
                                "deadline": "1404/10/20",
                                "executionDate": "1404/11/08",
                                "owner": null,
                                "delayDays": "18"
                        }
                ]
        },
        {
                "id": 80,
                "name": "اتوماسیون",
                "domain": "امور اداری",
                "moavenat": "امور اداری",
                "processes": [
                        {
                                "id": 80001,
                                "title": "آرشیو تا پایان 1403 و بروزرسانی نسخه",
                                "deadline": "1404/10/15",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "49"
                        },
                        {
                                "id": 80002,
                                "title": "راه اندازی لود بالانس",
                                "deadline": "1404/11/01",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "33"
                        }
                ]
        },
        {
                "id": 81,
                "name": "رصد و پایش پروژه های ملی",
                "domain": "آمار",
                "moavenat": "آمار",
                "processes": [
                        {
                                "id": 81001,
                                "title": "پیاده سازی فرمهای جمع آوری اطلاعات مربوط به رصد و پایش پروژه های ملی",
                                "deadline": "1404/10/15",
                                "executionDate": null,
                                "owner": "انجام نشده و از دستور خارج شده",
                                "description": "با تغییر لیست شاخصها، کلا این تسک از دستور کار خارج شد. هر گونه داده مورد نیاز میتواند در سامانه عملیاتی مربوطه ثبت شود.",
                                "delayDays": "49"
                        }
                ]
        },
        {
                "id": 82,
                "name": "ltms",
                "domain": "آموزش مجازی",
                "moavenat": "آموزش مجازی",
                "processes": [
                        {
                                "id": 82001,
                                "title": "جایگزینی سامانه جدید",
                                "deadline": "1404/10/15",
                                "executionDate": null,
                                "owner": "انجام نشده",
                                "description": "پیگیری از جانب مرکز برنامه ریزی انجام نشده، جلسه کنترل پروژه با عدم حضور نماینده مرکز برنامه ریزی در 29 بهمن لغو و به روز شنبه 2 اسفند منتقل شد. برنامه نویس در هفته های اخیر تنظیمات مربوط به سامانه آموزش خانواده را انجام داده است.",
                                "delayDays": "49"
                        },
                        {
                                "id": 82002,
                                "title": "آموزش مدرسان خانواده",
                                "deadline": "1404/11/15",
                                "executionDate": null,
                                "owner": null,
                                "description": "انجام نشده. سامانه آموزش خانواده  در تاریخ 27 بهمن رونمایی شد",
                                "delayDays": "19"
                        }
                ]
        },
        {
                "id": 83,
                "name": "انتخاب و انتصاب مدیران",
                "domain": "منابع انسانی",
                "moavenat": "منابع انسانی",
                "processes": [
                        {
                                "id": 83001,
                                "title": "ثبت درخواست",
                                "deadline": "1404/10/15",
                                "executionDate": null,
                                "owner": null,
                                "description": "عدم مراجعه حوزه بهره بردار",
                                "delayDays": "49"
                        },
                        {
                                "id": 83002,
                                "title": "ارزیابی متقاضی",
                                "deadline": "1404/11/01",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "33"
                        },
                        {
                                "id": 83003,
                                "title": "انتخاب و انتصاب مدیران",
                                "deadline": "1405/01/25",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 83004,
                                "title": "ثبت مجوز",
                                "deadline": "1405/03/01",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 84,
                "name": "زیر ساخت امضای دیجیتال",
                "domain": "نامشخص",
                "moavenat": "نامشخص",
                "processes": [
                        {
                                "id": 84001,
                                "title": "ارائه راه حل زیر ساخت امضای دیجیتال",
                                "deadline": "1404/10/15",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "49"
                        }
                ]
        },
        {
                "id": 85,
                "name": "سیدا",
                "domain": "دانش آموزی",
                "moavenat": "دانش آموزی",
                "processes": [
                        {
                                "id": 85001,
                                "title": "پیاده سازی فرایندهای آموزشی مدارس بین الملل",
                                "deadline": "1404/10/15",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "49"
                        },
                        {
                                "id": 85002,
                                "title": "باز طراحی پایگاه داده سامانه سیدا",
                                "deadline": "1404/10/29",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "35"
                        },
                        {
                                "id": 85003,
                                "title": "تعریف رشته ها و دروس جدید کار دانش بر اساس کدینگ ایسکت",
                                "deadline": "1405/02/01",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 86,
                "name": "پرسنل خارج ازکشور",
                "domain": "منابع انسانی",
                "moavenat": "منابع انسانی",
                "processes": [
                        {
                                "id": 86001,
                                "title": "سامانه پرسنل خارج ازکشور",
                                "deadline": "1404/10/15",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "49"
                        }
                ]
        },
        {
                "id": 87,
                "name": "ارزیابی شایستگی معلمی",
                "domain": "منابع انسانی",
                "moavenat": "منابع انسانی",
                "processes": [
                        {
                                "id": 87001,
                                "title": "سامانه ارزیابی شایستگی معلمی",
                                "deadline": "1404/10/15",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "49"
                        }
                ]
        },
        {
                "id": 88,
                "name": "تحلیل نتایج",
                "domain": "سنجش",
                "moavenat": "سنجش",
                "processes": [
                        {
                                "id": 88001,
                                "title": "تحلیل نتایج آزمون های خرداد ( استان ، منطقه ، مدرسه و معلم )",
                                "deadline": "1404/10/20",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "44"
                        },
                        {
                                "id": 88002,
                                "title": "صدور کارنامه عملکرد مصححین",
                                "deadline": "1405/05/01",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 89,
                "name": "اصلاح اطلاعات پرسنل",
                "domain": "نامشخص",
                "moavenat": "نامشخص",
                "processes": [
                        {
                                "id": 89001,
                                "title": "الزام مراجعه کنندگان  my به تکمیل اطلاعات افراد تحت تکفل",
                                "deadline": "1404/10/25",
                                "executionDate": null,
                                "owner": "انجام شده",
                                "description": "در مای مدیو پیام هشدار عدم تکمیل به پرسنلی که تکمیل نکردند داده می شود. ولی سامانه قفل نمیشود.",
                                "delayDays": "39"
                        }
                ]
        },
        {
                "id": 90,
                "name": "سامانه امور مجلس",
                "domain": "حقوقی",
                "moavenat": "حقوقی",
                "processes": [
                        {
                                "id": 90001,
                                "title": "سپام",
                                "deadline": "1404/10/30",
                                "executionDate": null,
                                "owner": null,
                                "description": "فیدبک یا پیگیری از جانب حوزه بهره بردار نداشته ایم و سامانه فعال است.",
                                "delayDays": "34"
                        }
                ]
        },
        {
                "id": 91,
                "name": "نظارت (فرم ساز)",
                "domain": "همه حوزه ها و استانها",
                "moavenat": "همه حوزه ها و استانها",
                "processes": [
                        {
                                "id": 91001,
                                "title": "فرمهای نظارت بازرسان حوزه های امتحان نهایی، ثبت نام مدارس، و نظرسنجی از والدین",
                                "deadline": "1404/10/30",
                                "executionDate": null,
                                "owner": "انجام شده. عدم کیفیت",
                                "description": "در سامانه نظارت (فرمساز) انجام شده. طبق اعلام بهره بردار دائما با باگهای جدید در فرمها روبرو میشوند که کارایی و رضایت سامانه را کم کرده.",
                                "delayDays": "34"
                        }
                ]
        },
        {
                "id": 92,
                "name": "طرح‌ها",
                "domain": "دانش آموزی",
                "moavenat": "دانش آموزی",
                "processes": [
                        {
                                "id": 92001,
                                "title": "شروع طرح‌های شهاب و پاک دوره ابتدایی",
                                "deadline": "1404/11/01",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "33"
                        }
                ]
        },
        {
                "id": 93,
                "name": "جشنواره پژوهشسراها",
                "domain": "متوسطه",
                "moavenat": "متوسطه",
                "processes": [
                        {
                                "id": 93001,
                                "title": "ثبت نام مرحله منطقه ای (شروع جشنواره)",
                                "deadline": "1404/11/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "انجام شده",
                                "delayDays": "33"
                        },
                        {
                                "id": 93002,
                                "title": "داوری مرحله منطقه ای",
                                "deadline": "1405/03/01",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 93003,
                                "title": "داوری مرحله استانی",
                                "deadline": "1405/04/01",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 93004,
                                "title": "داوری مرحله کشوری",
                                "deadline": "1405/06/01",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 94,
                "name": "نقل و انتقالات",
                "domain": "منابع انسانی",
                "moavenat": "منابع انسانی",
                "processes": [
                        {
                                "id": 94001,
                                "title": "نقل و انتقالات",
                                "deadline": "1404/11/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "عدم مراجعه حوزه بهره بردار",
                                "delayDays": "33"
                        }
                ]
        },
        {
                "id": 95,
                "name": "پورتال روابط عمومی",
                "domain": "روابط عمومی",
                "moavenat": "روابط عمومی",
                "processes": [
                        {
                                "id": 95001,
                                "title": "ارتقای وضعیت شاخصهای ارزیابی درگاهها (سرعت)",
                                "deadline": "1404/11/15",
                                "executionDate": null,
                                "owner": null,
                                "description": "انجام نشده",
                                "delayDays": "19"
                        }
                ]
        },
        {
                "id": 96,
                "name": "سامانه ارزشیابی کارکنان",
                "domain": "نامشخص",
                "moavenat": "نامشخص",
                "processes": [
                        {
                                "id": 96001,
                                "title": "پیاده سازی بخش Front سامانه ارزشیابی کارکنان",
                                "deadline": "1404/11/30",
                                "executionDate": null,
                                "owner": null,
                                "delayDays": "4"
                        },
                        {
                                "id": 96002,
                                "title": "ارائه نسخه اولیه قابل بهره برداری سامانه ارزشیابی کارکنان",
                                "deadline": "1404/12/27",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 97,
                "name": "طرح تحول دیجیتال (بند خ ماده 107)",
                "domain": "برنامه هفتم",
                "moavenat": "برنامه هفتم",
                "processes": [
                        {
                                "id": 97001,
                                "title": "تدوین دستورالعمل رگولاتوری اپراتورهای آموزشی",
                                "deadline": "1404/12/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "توسط آقای حمیدزاده درحال پیگیری و انجام است.",
                                "delayDays": "3"
                        }
                ]
        },
        {
                "id": 98,
                "name": "مدارس تراز",
                "domain": "دفتر وزیر (آقای کمرئی)",
                "moavenat": "دفتر وزیر (آقای کمرئی)",
                "processes": [
                        {
                                "id": 98001,
                                "title": "راه اندازی سامانه",
                                "deadline": "1404/12/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "مستندات جدید برای پیاده سازی به برنامه نویس تحویل داده شد و جلسات کنترل پروژه هفتگی برقرار شده است.",
                                "delayDays": "3"
                        }
                ]
        },
        {
                "id": 99,
                "name": "ارزیابی عملکرد",
                "domain": "دولت الکترونیک",
                "moavenat": "دولت الکترونیک",
                "processes": [
                        {
                                "id": 99001,
                                "title": "ثبت اقدامات ارزیابی شهید رجایی 1404",
                                "deadline": "1404/12/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "در حال انجام.",
                                "delayDays": "3"
                        }
                ]
        },
        {
                "id": 100,
                "name": "ثبت برنامه ها، اهداف و شاخصهای سال 1405",
                "domain": "دولت الکترونیک",
                "moavenat": "دولت الکترونیک",
                "processes": [
                        {
                                "id": 100001,
                                "title": "ثبت برنامه ها و اهداف سال 1405 مرکز در سامانه برنامه ریزی",
                                "deadline": "1404/12/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "در حال انجام",
                                "delayDays": "3"
                        }
                ]
        },
        {
                "id": 101,
                "name": "پروفایل سازمانی",
                "domain": "منابع انسانی",
                "moavenat": "منابع انسانی",
                "processes": [
                        {
                                "id": 101001,
                                "title": "سامانه پروفایل سازمانی",
                                "deadline": "1404/12/01",
                                "executionDate": null,
                                "owner": null,
                                "description": "کار پیاده سازی شروع شده و در حال پیشرفت است.",
                                "delayDays": "3"
                        }
                ]
        },
        {
                "id": 102,
                "name": "هدایت تحصیلی",
                "domain": "دانش آموزی",
                "moavenat": "دانش آموزی",
                "processes": [
                        {
                                "id": 102001,
                                "title": "فعالیت‌های اولیه هدایت تحصیلی",
                                "deadline": "1404/12/15",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 102002,
                                "title": "نمون برگ هدایت تحصیلی",
                                "deadline": "1405/04/15",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 103,
                "name": "تجمیع کلیه سوابق سامانه های دانش آموزی قبلی(ویندوزی، وب، سناد و ...)",
                "domain": "دانش آموزی",
                "moavenat": "دانش آموزی",
                "processes": [
                        {
                                "id": 103001,
                                "title": "تجمیع کلیه سوابق سامانه های دانش آموزی قبلی(ویندوزی، وب، سناد و ...)",
                                "deadline": "1404/12/28",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 104,
                "name": "تکمیل سامانه تحت وب حقوق و دستمزد",
                "domain": "مالی",
                "moavenat": "مالی",
                "processes": [
                        {
                                "id": 104001,
                                "title": "تکمیل سامانه تحت وب حقوق و دستمزد",
                                "deadline": "1404/12/28",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 105,
                "name": "سامانه های حقوقی",
                "domain": "حقوقی",
                "moavenat": "حقوقی",
                "processes": [
                        {
                                "id": 105001,
                                "title": "چهار زیرسامانه",
                                "deadline": "1404/12/28",
                                "executionDate": null,
                                "owner": null,
                                "description": "متوقف (عدم تخصیص برنامه نویس)"
                        }
                ]
        },
        {
                "id": 106,
                "name": "همشاگردی",
                "domain": "آموزش مجازی",
                "moavenat": "آموزش مجازی",
                "processes": [
                        {
                                "id": 106001,
                                "title": "راه اندازی بخش آموزش اولیا",
                                "deadline": "1404/12/29",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 107,
                "name": "فیبر نوری",
                "domain": "هوشمندسازی مدارس",
                "moavenat": "هوشمندسازی مدارس",
                "processes": [
                        {
                                "id": 107001,
                                "title": "پیگیری فیبر نوری مدارس",
                                "deadline": "1404/12/29",
                                "executionDate": null,
                                "owner": null,
                                "description": "اتصال 10هزار مدرسه"
                        }
                ]
        },
        {
                "id": 108,
                "name": "تکمیل پایگاه داده ها (ماده 107)",
                "domain": "برنامه هفتم",
                "moavenat": "برنامه هفتم",
                "processes": [
                        {
                                "id": 108001,
                                "title": "ارائه برنامه عملیاتی تکمیل پایگاه داده ها",
                                "deadline": "1404/12/29",
                                "executionDate": null,
                                "owner": null,
                                "description": "میتوان پروژه تکمیل پایگاه سوابق تحصیلی را در نظر گرفت اما برنامه زمانبندی و اقدامات ذیل آن مشخص نیست."
                        }
                ]
        },
        {
                "id": 109,
                "name": "مرکز داده",
                "domain": "مرکز داده",
                "moavenat": "مرکز داده",
                "processes": [
                        {
                                "id": 109001,
                                "title": "ارتقاء و استاندارد سازی مرکز داده وزارت آموزش و پرورش(ارتقاء به استاندارد Tier3)",
                                "deadline": "1404/12/29",
                                "executionDate": null,
                                "owner": null,
                                "description": "کولینگ در دست اقدام می باشد"
                        },
                        {
                                "id": 109002,
                                "title": "ایجاد مرکز داده Disaster استاندارد وزارت آموزش و پرورش",
                                "deadline": "1404/12/29",
                                "executionDate": null,
                                "owner": null,
                                "description": "مکاتبه شده است منتظر تامین منابع می باشد (مکاتبه مجدد جهت تامین اعتبار از محل آزمون ها در صورت تایید)"
                        },
                        {
                                "id": 109003,
                                "title": "تضمین پایداری مرکز داده وزارت آموزش و پرورش به میزان 99/999(ارائه برنامه عملیاتی و پیگیری اجرای آن)",
                                "deadline": "1404/12/29",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 109004,
                                "title": "تدوین BCP و DRP وزارت آموزش و پرورش",
                                "deadline": "1404/12/29",
                                "executionDate": null,
                                "owner": null,
                                "description": "انجام شده است (مستندات تقدیم می گردد)"
                        }
                ]
        },
        {
                "id": 110,
                "name": "تسهيلات بانك ملي",
                "domain": "منابع مالی",
                "moavenat": "منابع مالی",
                "processes": [
                        {
                                "id": 110001,
                                "title": "شروع سال مالي جديد / خاتمه سال قبل - فرايند در طول سال",
                                "deadline": "1405/01/01",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 111,
                "name": "صندوق وام ضروري",
                "domain": "منابع مالی",
                "moavenat": "منابع مالی",
                "processes": [
                        {
                                "id": 111001,
                                "title": "شروع سال مالي جديد / خاتمه سال قبل - فرايند در طول سال",
                                "deadline": "1405/01/01",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 112,
                "name": "آزمون ورودی مدارس نمونه دولتی و سمپاد",
                "domain": "سنجش",
                "moavenat": "سنجش",
                "processes": [
                        {
                                "id": 112001,
                                "title": "تست سامانه ی ثبت نام آزمون سمپاد و نمونه دولتی",
                                "deadline": "1405/01/14",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 112002,
                                "title": "فعال سازی سامانه ی ثبت نام آزمون سمپاد و نمونه دولتی",
                                "deadline": "1405/01/15",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 112003,
                                "title": "گزارش گیری ثبت نام آزمون  سمپاد و نمونه دولتی و ارسال آن برای سامانه ی فاینال جهت حوزه بندی",
                                "deadline": "1405/02/15",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 112004,
                                "title": "شروع فرایند قطب بندی حوزه های امتحانی آزمون سمپاد و نمونه دولتی",
                                "deadline": "1405/02/20",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 112005,
                                "title": "فعال سازی و شروع فرایند حوزه بندی دانش آموزان ثبت نام شده در آزمون سمپاد و نمونه دولتی",
                                "deadline": "1405/02/30",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 112006,
                                "title": "آلبوم های حضور و غیاب و برچسب های صندلی در سامانه ی فاینال برای آزمون سمپاد و نمونه دولتی",
                                "deadline": "1405/03/10",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 112007,
                                "title": "فعال سازی کارت ورود به جلسه ی آزمون سمپاد و نمونه دولتی برای دانش آموزان",
                                "deadline": "1405/03/10",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 112008,
                                "title": "اعلام نتایج آزمون سمپاد و نمونه دولتی",
                                "deadline": "1405/04/15",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 112009,
                                "title": "فعال سازی ثبت اعتراض برای دانش آموزان پس از مشاهده ی کارنامه سمپاد و نمونه دولتی",
                                "deadline": "1405/04/15",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 112010,
                                "title": "تحویل فایل خروجی اعتراضات ثبت شده در کارنامه ی سمپاد و نمونه دولتی",
                                "deadline": "1405/04/30",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 112011,
                                "title": "اعلام نتایج تجدید نظر در کارنامه ی سمپاد و نمونه دولتی",
                                "deadline": "1405/05/15",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 113,
                "name": "مدیریت دانش",
                "domain": "امور اداری",
                "moavenat": "امور اداری",
                "processes": [
                        {
                                "id": 113001,
                                "title": "راه اندازی سامانه مدیریت دانش",
                                "deadline": "1405/01/30",
                                "executionDate": null,
                                "owner": null,
                                "description": "متوقف (عدم تخصیص برنامه نویس)"
                        }
                ]
        },
        {
                "id": 114,
                "name": "مراکز مشاوره انجمن",
                "domain": "انجمن اولیا",
                "moavenat": "انجمن اولیا",
                "processes": [
                        {
                                "id": 114001,
                                "title": "مدیریت مراکز مشاوره",
                                "deadline": "1405/01/30",
                                "executionDate": null,
                                "owner": null,
                                "description": "قابل طرح در کمیته دولت الکترونیک"
                        }
                ]
        },
        {
                "id": 115,
                "name": "ارزیابی عملکرد ملی",
                "domain": "دولت الکترونیک",
                "moavenat": "دولت الکترونیک",
                "processes": [
                        {
                                "id": 115001,
                                "title": "تکمیل فرم ارزیابی عملکرد در سامانه معنا (اداری استخدامی) و بارگذاری مستندات",
                                "deadline": "1405/01/31",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 116,
                "name": "مشاهده",
                "domain": "منابع انسانی",
                "moavenat": "منابع انسانی",
                "processes": [
                        {
                                "id": 116001,
                                "title": "تعریف چارت و تشکیلات سازمانی مناطق جدید، وتجزیه مناطق",
                                "deadline": "1405/02/01",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 116002,
                                "title": "شناسه ملی اماکن",
                                "deadline": "1405/04/01",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 116003,
                                "title": "ثبت موسس / وابسته",
                                "deadline": "1405/04/01",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 116004,
                                "title": "درخواست کد واحد سازمانی جدید",
                                "deadline": "1405/05/01",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 117,
                "name": "ثبت نام",
                "domain": "نامشخص",
                "moavenat": "نامشخص",
                "processes": [
                        {
                                "id": 117001,
                                "title": "دریافت لیست اسمی لازم التعلیم از ثبت احوال",
                                "deadline": "1405/02/01",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 118,
                "name": "کتب درسی (از مای مدیو)",
                "domain": "نامشخص",
                "moavenat": "نامشخص",
                "processes": [
                        {
                                "id": 118001,
                                "title": "ثبت نام کتب درسی",
                                "deadline": "1405/02/01",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 119,
                "name": "تقدیرنامه",
                "domain": "همه حوزه ها و استانها",
                "moavenat": "همه حوزه ها و استانها",
                "processes": [
                        {
                                "id": 119001,
                                "title": "پیک استفاده از آن روز معلم، روز زن، و عید نوروز است.",
                                "deadline": "1405/02/10",
                                "executionDate": null,
                                "owner": null,
                                "description": "سامانه از مردادماه برنامه نویس ندارد و جلسات کنترل پروژه متوقف شده است. پشتیبانی سامانه برقرار است"
                        }
                ]
        },
        {
                "id": 120,
                "name": "پاسخگویی به شکایات",
                "domain": "اداره ارزیابی عملکرد",
                "moavenat": "اداره ارزیابی عملکرد",
                "processes": [
                        {
                                "id": 120001,
                                "title": "پیک استفاده از آن در ایام ثبت نام مدارس است",
                                "deadline": "1405/03/01",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 121,
                "name": "ساماندهی نیروی انسانی (سنا)",
                "domain": "منابع انسانی",
                "moavenat": "منابع انسانی",
                "processes": [
                        {
                                "id": 121001,
                                "title": "شیوه نامه ساماندهی",
                                "deadline": "1405/03/01",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 121002,
                                "title": "ثبت تفاهم نامه",
                                "deadline": "1405/03/01",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 121003,
                                "title": "شروع سال تحصیلی در سامانه",
                                "deadline": "1405/04/01",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 121004,
                                "title": "صدور ابلاغ ااولیه",
                                "deadline": "1405/04/01",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 121005,
                                "title": "ایجاد تراز",
                                "deadline": "1405/05/01",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 121006,
                                "title": "ثبت مجوزپرسنل",
                                "deadline": "1405/05/01",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 121007,
                                "title": "تایید ضوابط ابلاغ",
                                "deadline": "1405/06/01",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 122,
                "name": "جهش",
                "domain": "دانش آموزی",
                "moavenat": "دانش آموزی",
                "processes": [
                        {
                                "id": 122001,
                                "title": "جهش تحصیلی مقطع ابتدایی",
                                "deadline": "1405/03/15",
                                "executionDate": null,
                                "owner": null
                        },
                        {
                                "id": 122002,
                                "title": "جهش تحصیلی",
                                "deadline": "1405/05/01",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 123,
                "name": "لباس فرم مدارس",
                "domain": "انجمن اولیا",
                "moavenat": "انجمن اولیا",
                "processes": [
                        {
                                "id": 123001,
                                "title": "انتخاب لباس فرم",
                                "deadline": "1405/04/01",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 124,
                "name": "ارزیابی خدمات توسط سازمان فناوری",
                "domain": "دولت الکترونیک",
                "moavenat": "دولت الکترونیک",
                "processes": [
                        {
                                "id": 124001,
                                "title": "ارزیابی",
                                "deadline": "1405/04/01",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 125,
                "name": "انتشارات انجمن اولیا",
                "domain": "انجمن اولیا",
                "moavenat": "انجمن اولیا",
                "processes": [
                        {
                                "id": 125001,
                                "title": "سفارش مجلات",
                                "deadline": "1405/05/01",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        },
        {
                "id": 126,
                "name": "حسابداري مدارس",
                "domain": "منابع مالی",
                "moavenat": "منابع مالی",
                "processes": [
                        {
                                "id": 126001,
                                "title": "امور مرتبط با حسابداري مدارس- شروع سال  مالي / خاتمه سال قبل",
                                "deadline": "1405/07/01",
                                "executionDate": null,
                                "owner": null
                        }
                ]
        }
]
    };
  },

  computed: {
    timelineDays() {

  const allDates = this.filteredSystems.flatMap(system =>
    system.processes.map(process =>
      this.$moment(
        process.deadline,
        "jYYYY/jMM/jDD"
      )
    )
  ).filter(d => d.isValid())

  if (!allDates.length && !this.fromDate && !this.toDate) {
    return []
  }

  const start =
  this.fromDate
    ? this.$moment(
        this.fromDate,
        "jYYYY/jMM/jDD"
      )
    : allDates.length ? this.$moment.min(allDates) : this.$moment()


  const end =
  this.toDate
    ? this.$moment(
        this.toDate,
        "jYYYY/jMM/jDD"
      )
    : allDates.length ? this.$moment.max(allDates) : this.$moment()

  const dayOfWeekMap = { 6: 'ش', 0: 'ی', 1: 'د', 2: 'س', 3: 'چ', 4: 'پ', 5: 'ج' }
  const jMonthNames = ['فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور','مهر','آبان','آذر','دی','بهمن','اسفند']
  const days = []
  const current = start.clone()

  while (current.isSameOrBefore(end)) {
    const jMonth = parseInt(current.format("jMM"), 10)
    days.push({
      date: current.format("jYYYY/jMM/jDD"),
      day: current.format("jDD"),
      month: jMonthNames[jMonth - 1] || current.format("jMMMM"),
      dayOfWeek: dayOfWeekMap[current.day()] || ''
    })
    current.add(1, "day")
  }

  return days
},

currentYear() {
  if (!this.timelineDays.length) return ''
  return this.timelineDays[0].date.split('/')[0]
},

selectedRangeDays() {
  if (this.tempFromDate && this.tempToDate) {
    const from = this.$moment(this.tempFromDate, 'jYYYY/jMM/jDD')
    const to   = this.$moment(this.tempToDate,   'jYYYY/jMM/jDD')
    return to.diff(from, 'days') + 1
  }
  return this.ganttItems.length
},

totalGanttDays() {
  const allDates = this.filteredSystems.flatMap(system =>
    system.processes.map(process =>
      this.$moment(process.deadline, "jYYYY/jMM/jDD")
    )
  ).filter(d => d.isValid())
  if (!allDates.length && !this.fromDate && !this.toDate) return 0
  const start = this.fromDate ? this.$moment(this.fromDate, "jYYYY/jMM/jDD") : allDates.length ? this.$moment.min(allDates) : this.$moment()
  const end = this.toDate ? this.$moment(this.toDate, "jYYYY/jMM/jDD") : allDates.length ? this.$moment.max(allDates) : this.$moment()
  return end.diff(start, 'days') + 1
},

yearMonths() {
  const year = this.activeYear
  if (!year) return []
  const names = ['فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور','مهر','آبان','آذر','دی','بهمن','اسفند']
  return names.map((name, i) => ({
    key: `${year}/${String(i + 1).padStart(2, '0')}`,
    name
  }))
},

fixedWeeks() {
  return [
    { index: 0, label: 'هفته اول' },
    { index: 1, label: 'هفته دوم' },
    { index: 2, label: 'هفته سوم' },
    { index: 3, label: 'هفته چهارم' }
  ]
},

ganttHeaderMonths() {
  const months = []
  let current = null
  for (const day of this.timelineDays) {
    const monthKey = day.date.substring(0, 7)
    if (!current || current.key !== monthKey) {
      current = { key: monthKey, month: day.month, count: 0 }
      months.push(current)
    }
    current.count++
  }
  return months
},

ganttHeaderWeeks() {
  const monthsMap = []
  let currentMonth = null
  let currentWeek = null
  const weekLabels = ['هفته اول', 'هفته دوم', 'هفته سوم', 'هفته چهارم', 'هفته پنجم']

  for (const day of this.timelineDays) {
    const monthKey = day.date.substring(0, 7)
    const dayNum = parseInt(day.day, 10)
    const weekIndex = Math.floor((dayNum - 1) / 7)
    const weekKey = monthKey + '/w' + weekIndex

    if (!currentMonth || currentMonth.key !== monthKey) {
      currentMonth = { key: monthKey, weeks: [] }
      monthsMap.push(currentMonth)
      currentWeek = null
    }

    if (!currentWeek || currentWeek.key !== weekKey) {
      currentWeek = { key: weekKey, monthKey, weekIndex, label: weekLabels[weekIndex] || 'هفته ' + (weekIndex + 1), count: 0 }
      currentMonth.weeks.push(currentWeek)
    }
    currentWeek.count++
  }
  return monthsMap
},

flatGanttWeeks() {
  return this.ganttHeaderWeeks.flatMap(month => month.weeks)
},

pagedSystems() {
  return this.filteredSystems.slice(0, this.visibleCount)
},

ganttItems() {

  if (!this.timelineDays.length) {
    return []
  }

  const startDate = this.$moment(
    this.timelineDays[0].date,
    "jYYYY/jMM/jDD"
  )

  return this.filteredSystems.flatMap(system =>
    system.processes.map(process => ({
      ...process,
      systemName: system.name,
      dayOffset: this.$moment(process.deadline, "jYYYY/jMM/jDD").diff(startDate, "days")
    }))
  ).filter(item => {
    if (this.selectedDayDate) return item.deadline === this.selectedDayDate
    return item.dayOffset >= 0 && item.dayOffset < this.timelineDays.length
  })
},
    groupedGanttItems() {
      if (!this.timelineDays.length) return []
      const startDate = this.$moment(this.timelineDays[0].date, "jYYYY/jMM/jDD")
      return this.filteredSystems.map(system => ({
        systemId: system.id,
        systemName: system.name,
        processes: system.processes
          .map(process => ({
            ...process,
            systemName: system.name,
            dayOffset: this.$moment(process.deadline, "jYYYY/jMM/jDD").diff(startDate, "days")
          }))
          .filter(item => {
            if (this.selectedDayDate) return item.deadline === this.selectedDayDate
            return item.dayOffset >= 0 && item.dayOffset < this.timelineDays.length
          })
      })).filter(group => group.processes.length > 0)
    },

    flatGanttRows() {
      const rows = []
      for (const group of this.groupedGanttItems) {
        group.processes.forEach((item, idx) => {
          rows.push({
            ...item,
            rowKey: 'row-' + item.id,
            isFirstInGroup: idx === 0,
            isLastInGroup: idx === group.processes.length - 1
          })
        })
      }
      return rows
    },

    ganttSystemBars() {
      if (!this.timelineDays.length) return []
      const startDate = this.$moment(this.timelineDays[0].date, "jYYYY/jMM/jDD")
      return this.filteredSystems.map(system => {
        const offsets = system.processes
          .filter(p => p.deadline)
          .map(p => this.$moment(p.deadline, "jYYYY/jMM/jDD").diff(startDate, "days"))
          .filter(d => d >= 0 && d < this.timelineDays.length)
        if (!offsets.length) return null
        return { id: system.id, name: system.name, dayOffset: Math.min(...offsets) }
      }).filter(Boolean)
    },

    ganttItemsWithLanes() {
      const items = this.ganttItems
      if (!items.length) return []
      const barWidth = 120
      const sorted = [...items].sort((a, b) => a.dayOffset - b.dayOffset)
      const laneEnds = []
      return sorted.map(item => {
        const start = item.dayOffset * this.dayWidth
        const end = start + barWidth
        let lane = laneEnds.findIndex(e => e <= start)
        if (lane === -1) { lane = laneEnds.length; laneEnds.push(end) }
        else { laneEnds[lane] = end }
        return { ...item, lane }
      })
    },

    maxProjectLane() {
      if (!this.ganttItemsWithLanes.length) return 0
      return Math.max(...this.ganttItemsWithLanes.map(i => i.lane))
    },

    upcomingProcesses() {

      return this.systems
        .flatMap(system =>
          system.processes.map(process => {

            const deadlineInfo =
              this.getDeadlineInfo(
                process.deadline,
                process.executionDate
              )

            return {
              ...process,
              systemName: system.name,
              deadlineInfo
            }
          })
        )
        .filter(item =>
          [
            "today",
            "upcoming"
          ].includes(
            item.deadlineInfo.status
          )
        )
        .sort(
          (a, b) =>
            a.deadlineInfo.sortValue -
            b.deadlineInfo.sortValue
        )
    },
    filteredSystems() {
      return this.systems
        .map(system => ({
          ...system,
          processes: system.processes.filter(process => {
            return (
              this.matchesSearch(system, process) &&
              this.matchesDomain(system) &&
              this.matchesStatus(process) &&
              this.matchDateRange(process) && 
              this.deadlineMatch(process)

            );
          })
        }))
        .filter(system => system.processes.length);
    },
    deadlineOptions() {
      return [
        {
          value: null,
          text: "همه ددلاین‌ها"
        },
        {
          value: "today",
          text: "امروز"
        },
        {
          value: "week",
          text: "۷ روز آینده"
        },
        {
          value: "overdue",
          text: "گذشته از ددلاین"
        },
        {
          value: "month",
          text: "۳۰ روز آینده"
        }
      ];
    },
    upcomingDeadlines() {
      return this.systems
        .flatMap(system =>
          system.processes.map(process => ({
            ...process,
            systemName: system.name,
            deadlineInfo: this.getDeadlineInfo(
              process.deadline,
              process.executionDate
            )
          }))
        )
        .filter(item =>
          ["today", "upcoming", "overdue"].includes(
            item.deadlineInfo.status
          )
        )
        .sort(
          (a, b) =>
            a.deadlineInfo.sortValue -
            b.deadlineInfo.sortValue
        );
    },
    domainOptions() {
      const domains = [
        ...new Set(this.systems.map(x => x.domain))
      ];

      return [
        { value: null, text: "همه حوزه‌ها" },
        ...domains.map(x => ({
          value: x,
          text: x
        }))
      ];
    },
    statusOptions() {
      return [
        {
          value: null,
          text: "همه وضعیت‌ها"
        },
        {
          value: "overdue",
          text: "تاخیر"
        },
        {
          value: "today",
          text: "امروز"
        },
        {
          value: "upcoming",
          text: "این هفته"
        },
        {
          value: "future",
          text: "آینده"
        }
      ];
    },
    dashboardStats() {
      const all = this.filteredSystems.flatMap(x => x.processes);

      return {
        overdue: all.filter(x => this.getDeadlineInfo(x.deadline, x.executionDate).status === "overdue").length,
        today:   all.filter(x => this.getDeadlineInfo(x.deadline, x.executionDate).status === "today").length,
        upcoming: all.filter(x => this.getDeadlineInfo(x.deadline, x.executionDate).status === "upcoming").length,
        done:    all.filter(x => this.getDeadlineInfo(x.deadline, x.executionDate).status === "done").length
      };
    },

    hasPrevEvents() {
      if (!this.fromDate) return false;
      const from = this.$moment(this.fromDate, 'jYYYY/jMM/jDD');
      return this.systems.some(s => s.processes.some(p => {
        if (!p.deadline) return false;
        const d = this.$moment(p.deadline, 'jYYYY/jMM/jDD');
        return d.isValid() && d.isBefore(from, 'day');
      }));
    },

    hasNextEvents() {
      if (!this.toDate) return false;
      const to = this.$moment(this.toDate, 'jYYYY/jMM/jDD');
      return this.systems.some(s => s.processes.some(p => {
        if (!p.deadline) return false;
        const d = this.$moment(p.deadline, 'jYYYY/jMM/jDD');
        return d.isValid() && d.isAfter(to, 'day');
      }));
    },
  },

  methods: {
    toggleCharts() {
      this.showCharts = !this.showCharts;
      if (this.showCharts) {
        this.$nextTick(() => this.initCharts());
      } else {
        this.destroyCharts();
      }
    },

    destroyCharts() {
      Object.values(this._chartInstances).forEach(c => { try { c && c.destroy(); } catch(e) {} });
      this._chartInstances = {};
    },

    initCharts() {
      this.destroyCharts();

      const sourceSystems = this.chartUseFilter ? this.filteredSystems : this.systems;
      const allProcesses = sourceSystems.flatMap(s => s.processes);

      // آمار وضعیت‌ها
      const statusCounts = { overdue: 0, today: 0, upcoming: 0, done: 0, future: 0 };
      allProcesses.forEach(p => {
        const s = this.getDeadlineInfo(p.deadline, p.executionDate).status;
        if (statusCounts[s] !== undefined) statusCounts[s]++;
        else statusCounts.future++;
      });

      const ctx1 = this.$refs.chartStatus;
      if (ctx1) {
        this._chartInstances.status = new Chart(ctx1, {
          type: 'doughnut',
          data: {
            labels: ['تأخیر', 'امروز', 'هفته آینده', 'انجام شده', 'آینده'],
            datasets: [{
              data: [statusCounts.overdue, statusCounts.today, statusCounts.upcoming, statusCounts.done, statusCounts.future],
              backgroundColor: ['#e74c3c','#f39c12','#3498db','#2ecc71','#95a5a6'],
              borderWidth: 2,
              borderColor: '#fff'
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            cutoutPercentage: 70,
            legend: { position: 'bottom', labels: { fontSize: 11, padding: 8, usePointStyle: true } }
          }
        });
      }

      // آمار به تفکیک حوزه (تعداد تسک‌ها از منبع فیلتر شده)
      const domainMap = {};
      sourceSystems.forEach(s => {
        if (!domainMap[s.domain]) domainMap[s.domain] = { total: 0, done: 0, overdue: 0 };
        domainMap[s.domain].total += s.processes.length;
        s.processes.forEach(p => {
          if (p.executionDate) domainMap[s.domain].done++;
          else if (this.getDeadlineInfo(p.deadline, p.executionDate).status === 'overdue') domainMap[s.domain].overdue++;
        });
      });
      const domainLabels = Object.keys(domainMap);

      // نرخ تکمیل همیشه از کل تسک‌های هر حوزه محاسبه می‌شود (نه فقط تسک‌های فیلتر شده)
      const completionMap = {};
      this.systems.forEach(s => {
        if (!domainLabels.includes(s.domain)) return;
        if (!completionMap[s.domain]) completionMap[s.domain] = { total: 0, done: 0 };
        completionMap[s.domain].total += s.processes.length;
        s.processes.forEach(p => { if (p.executionDate) completionMap[s.domain].done++; });
      });

      const ctx2 = this.$refs.chartDomain;
      if (ctx2) {
        this._chartInstances.domain = new Chart(ctx2, {
          type: 'bar',
          data: {
            labels: domainLabels,
            datasets: [
              { label: 'کل', data: domainLabels.map(d => domainMap[d].total), backgroundColor: 'rgba(46,134,193,0.7)', borderColor: '#2e86c1', borderWidth: 1 },
              { label: 'انجام شده', data: domainLabels.map(d => domainMap[d].done), backgroundColor: 'rgba(39,174,96,0.7)', borderColor: '#27ae60', borderWidth: 1 },
              { label: 'تأخیر', data: domainLabels.map(d => domainMap[d].overdue), backgroundColor: 'rgba(231,76,60,0.7)', borderColor: '#e74c3c', borderWidth: 1 }
            ]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            legend: { position: 'bottom', labels: { fontSize: 10, padding: 8, usePointStyle: true } },
            scales: {
              yAxes: [{ ticks: { beginAtZero: true, stepSize: 1 }, gridLines: { color: 'rgba(0,0,0,0.05)' } }],
              xAxes: [{ ticks: { fontSize: 9 }, gridLines: { display: false } }]
            }
          }
        });
      }

      // نرخ تکمیل افقی
      const ctx3 = this.$refs.chartCompletion;
      if (ctx3) {
        const palette = ['#3498db','#2ecc71','#e74c3c','#f39c12','#9b59b6','#1abc9c','#e67e22','#34495e'];
        this._chartInstances.completion = new Chart(ctx3, {
          type: 'horizontalBar',
          data: {
            labels: domainLabels,
            datasets: [{
              label: 'درصد تکمیل (%)',
              data: domainLabels.map(d => {
                const { total, done } = completionMap[d] || { total: 0, done: 0 };
                return total ? Math.round((done / total) * 100) : 0;
              }),
              backgroundColor: domainLabels.map((_, i) => palette[i % palette.length]),
              borderWidth: 1
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            legend: { display: false },
            scales: {
              xAxes: [{ ticks: { beginAtZero: true, max: 100, callback: v => v + '%' }, gridLines: { color: 'rgba(0,0,0,0.05)' } }],
              yAxes: [{ ticks: { fontSize: 9 }, gridLines: { display: false } }]
            }
          }
        });
      }
    },

    showTaskDetails(task) {
    const deadlineInfo = this.getDeadlineInfo(task.deadline, task.executionDate);
    
    this.selectedTask = {
      ...task,
      systemName: task.systemName,
      deadlineInfo: deadlineInfo,
      tag: task.tag || 'بدون تگ'
    };
    
    this.showTaskModal = true;
  },
  
  closeModal() {
    this.showTaskModal = false;
    this.selectedTask = null;
  },

  shareToBAle(task) {
    if (!task) return;
    const statusLine = task.deadlineInfo ? task.deadlineInfo.text : '';
    const lines = [
      '📋 اطلاعات تسک',
      '─────────────────',
      `🏢 سامانه: ${task.systemName || '—'}`,
      `📌 فرآیند: ${task.title || '—'}`,
      `📅 ددلاین: ${task.deadline || '—'}`,
      `✅ زمان اجرا: ${task.executionDate || 'انجام نشده'}`,
      `👤 مسئول: ${task.owner || 'نامشخص'}`,
      `📊 وضعیت: ${statusLine || '—'}`,
    ];
    if (task.description) {
      lines.push(`📝 توضیحات: ${task.description}`);
    }
    if (task.deadlineInfo && task.deadlineInfo.status === 'overdue') {
      lines.push('');
      lines.push(`⚠️ این تسک ${task.deadlineInfo.text} از ددلاین خود عبور کرده است.`);
    }
    const message = lines.join('\n');
    const url = 'https://ble.ir/share?url=my.medu.ir&text=' + encodeURIComponent(message);
    window.open(url, '_blank');
  },
  
  getStatusBadgeVariant(status) {
    switch (status) {
      case 'overdue': return 'danger';
      case 'today': return 'warning';
      case 'upcoming': return 'info';
      case 'done': return 'success';
      case 'future': return 'secondary';
      default: return 'primary';
    }
  },
  
  getStatusText(status, deadlineInfo) {
    if (status === 'done') {
      return deadlineInfo.text;
    }
    switch (status) {
      case 'overdue': return '⚠️ تاخیر دارد';
      case 'today': return '⚡ امروز';
      case 'upcoming': return '📅 در پیش رو';
      case 'future': return '🔮 آینده';
      default: return 'نامشخص';
    }
  },
    getGanttEventStyle(process) {
    const deadlineInfo = this.getDeadlineInfo(
      process.deadline,
      process.executionDate
    );
    
    const styles = {
      backgroundColor: '',
      borderColor: '',
      color: ''
    };
    
    switch (deadlineInfo.status) {
      case 'overdue':
        styles.backgroundColor = '#f8d7da';
        styles.borderColor = '#dc3545';
        styles.color = '#721c24';
        break;
      case 'today':
        styles.backgroundColor = '#fff3cd';
        styles.borderColor = '#ffc107';
        styles.color = '#856404';
        break;
      case 'upcoming':
        styles.backgroundColor = '#d1ecf1';
        styles.borderColor = '#17a2b8';
        styles.color = '#0c5460';
        break;
      case 'done':
        if (deadlineInfo.text.includes('تأخیر')) {
          styles.backgroundColor = '#fff3cd';
          styles.borderColor = '#ffc107';
          styles.color = '#856404';
        } else {
          styles.backgroundColor = '#d4edda';
          styles.borderColor = '#28a745';
          styles.color = '#155724';
        }
        break;
      case 'future':
        styles.backgroundColor = '#e2e3e5';
        styles.borderColor = '#6c757d';
        styles.color = '#383d41';
        break;
      default:
        styles.backgroundColor = '#e8f0ff';
        styles.borderColor = '#0d6efd';
        styles.color = '#004085';
    }
    
    return styles;
  },
    applyDateFilter() {
      this.filterFromDate = this.tempFromDate
      this.filterToDate   = this.tempToDate
      this.deadlineFilter = null
      this._syncHighlight(this.filterFromDate)
      if (this.filterFromDate) this.scrollGanttToDate(this.filterFromDate)
    },
 matchDateRange(process) {
  if (!process.deadline) return false
  const processDate = this.$moment(process.deadline, "jYYYY/jMM/jDD")
  if (this.filterFromDate) {
    if (processDate.isBefore(this.$moment(this.filterFromDate, "jYYYY/jMM/jDD"), "day")) return false
  }
  if (this.filterToDate) {
    if (processDate.isAfter(this.$moment(this.filterToDate, "jYYYY/jMM/jDD"), "day")) return false
  }
  return true
},
    filterByTag(tag) {
  this.selectedTag = tag
},

    shiftYear(delta) {
  const newYear = String(parseInt(this.activeYear) + delta)
  this.activeYear = newYear
  this.fromDate = `${newYear}/01/01`
  this.toDate = `${newYear}/12/29`
  this.tempFromDate = this.fromDate
  this.tempToDate = this.toDate
  this.filterFromDate = this.fromDate
  this.filterToDate = this.toDate
  this.deadlineFilter = null
},

    filterByYear(year) {
  if (!year) return
  this.activeYear = String(year)
  this.fromDate = `${year}/01/01`
  this.toDate = `${year}/12/29`
  this.tempFromDate = this.fromDate
  this.tempToDate = this.toDate
  this.filterFromDate = this.fromDate
  this.filterToDate = this.toDate
  this.deadlineFilter = null
},

    filterByMonth(monthKey) {
  const [year, month] = monthKey.split('/')
  const monthNum = parseInt(month)
  const daysInMonth = monthNum <= 6 ? 31 : monthNum <= 11 ? 30 : 29
  const from = `${year}/${month}/01`
  const to   = `${year}/${month}/${String(daysInMonth).padStart(2, '0')}`
  this.tempFromDate   = from
  this.tempToDate     = to
  this.filterFromDate = from
  this.filterToDate   = to
  this.deadlineFilter = null
  this.selectedMonthKey = monthKey
  this.scrollGanttToDate(from)
},

    filterByDay(dateStr) {
  this.selectedDayDate = this.selectedDayDate === dateStr ? null : dateStr
},

    filterByFixedWeek(weekIndex) {
  const monthKey = this.selectedMonthKey
  if (!monthKey) return
  const [year, month] = monthKey.split('/')
  const monthNum = parseInt(month)
  const daysInMonth = monthNum <= 6 ? 31 : monthNum <= 11 ? 30 : 29
  const startDay = weekIndex * 7 + 1
  const endDay = Math.min(startDay + 6, daysInMonth)
  const from = `${year}/${month}/${String(startDay).padStart(2, '0')}`
  const to   = `${year}/${month}/${String(endDay).padStart(2, '0')}`
  this.tempFromDate   = from
  this.tempToDate     = to
  this.filterFromDate = from
  this.filterToDate   = to
  this.deadlineFilter = null
  this.selectedWeekIndex = weekIndex
  this.scrollGanttToDate(from)
},

    filterByWeek(weekKey) {
  const wIndex = weekKey.lastIndexOf('/w')
  const monthKey = weekKey.substring(0, wIndex)
  const weekIndex = parseInt(weekKey.substring(wIndex + 2))
  const [year, month] = monthKey.split('/')
  const monthNum = parseInt(month)
  const daysInMonth = monthNum <= 6 ? 31 : monthNum <= 11 ? 30 : 29
  const startDay = weekIndex * 7 + 1
  const endDay = Math.min(startDay + 6, daysInMonth)
  this.fromDate = `${year}/${month}/${String(startDay).padStart(2, '0')}`
  this.toDate = `${year}/${month}/${String(endDay).padStart(2, '0')}`
  this.tempFromDate = this.fromDate
  this.tempToDate = this.toDate
  this.deadlineFilter = null
},
    getWeekProgress(deadline, executionDate) {

      if (executionDate) {
        return 100;
      }

      const today = this.$moment().startOf("day");

      const dueDate = this.$moment(
        deadline,
        ["jYYYY/jMM/jDD", "jYYYY-jMM-jDD"]
      ).startOf("day");

      const daysLeft = dueDate.diff(
        today,
        "days"
      );

      // تاخیر یا امروز
      if (daysLeft <= 0) {
        return 100;
      }

      // بیشتر از یک هفته
      if (daysLeft >= 7) {
        return 0;
      }

      return Math.round(
        ((7 - daysLeft) / 7) * 100
      );
    }, getWeekProgressVariant(deadline, executionDate) {

      const info = this.getDeadlineInfo(
        deadline,
        executionDate
      );

      switch (info.status) {

        case "overdue":
          return "danger";

        case "today":
          return "danger";

        case "upcoming":
          return "warning";

        case "done":
        case "done_late":
          return "success";

        default:
          return "info";
      }
    },
    getDeadlineInfo(deadline, executionDate) {

      const today = this.$moment().startOf("day");

      const dueDate = this.$moment(
        deadline,
        ["jYYYY/jMM/jDD", "jYYYY-jMM-jDD"]
      ).startOf("day");

      // انجام شده
      if (executionDate) {

        const doneDate = this.$moment(
          executionDate,
          ["jYYYY/jMM/jDD", "jYYYY-jMM-jDD"]
        ).startOf("day");

        const diff = doneDate.diff(
          dueDate,
          "days"
        );

        if (diff === 0) {
          return {
            status: "done",
            text: "انجام شده (به‌موقع)",
            variant: "success",
            sortValue: 999999
          };
        }

        if (diff < 0) {
          return {
            status: "done",
            text: `انجام شده (${Math.abs(diff)} روز زودتر)`,
            variant: "success",
            sortValue: 999999
          };
        }

        return {
          status: "done",
          text: `انجام شده (${diff} روز تأخیر)`,
          variant: "warning",
          sortValue: 999999
        };
      }

      // هنوز انجام نشده
      const diff = dueDate.diff(
        today,
        "days"
      );

      if (diff < 0) {
        return {
          status: "overdue",
          text: `${Math.abs(diff)} روز تأخیر`,
          variant: "danger",
          sortValue: diff
        };
      }

      if (diff === 0) {
        return {
          status: "today",
          text: "امروز",
          variant: "warning",
          sortValue: 0
        };
      }

      if (diff <= 7) {
        return {
          status: "upcoming",
          text: `${diff} روز مانده`,
          variant: "info",
          sortValue: diff
        };
      }

      return {
        status: "future",
        text: `${diff} روز مانده`,
        variant: "secondary",
        sortValue: diff
      };
    },

    matchesSearch(system, process) {
      if (!this.search) return true;

      const text = [
        system.name,
        system.domain,
        process.title,
        process.owner
      ]
        .join(" ")
        .toLowerCase();

      return text.includes(
        this.search.toLowerCase()
      );
    },

    matchesDomain(system) {
      if (!this.selectedDomain)
        return true;

      return (
        system.domain ===
        this.selectedDomain
      );
    },

    deadlineMatch(process) {

      if (!this.deadlineFilter) {
        return true;
      }

      const today = this.$moment();

      const deadline = this.$moment(
        process.deadline,
        "jYYYY/jMM/jDD"
      );

      const daysLeft = deadline.diff(
        today,
        "days"
      );

      switch (this.deadlineFilter) {

        case "today":
          return daysLeft === 0;

        case "week":
          return daysLeft >= 0 && daysLeft <= 7;

        case "month":
          return daysLeft >= 0 && daysLeft <= 30;

        case "overdue":
          return daysLeft < 0;

        default:
          return true;
      }
    },
    matchesStatus(process) {
      if (!this.selectedStatus)
        return true;

      return (
        this.getDeadlineInfo(
          process.deadline,
          process.executionDate
        ).status ===
        this.selectedStatus
      );
    },

    resetFilters() {
      this.search = "";
      this.selectedDomain = null;
      this.selectedStatus = null;
      this.deadlineFilter = null;
      this.visibleCount = this.pageSize;
    },

    loadMore() {
      this.visibleCount += this.pageSize;
    },

    _ganttEl() {
      return this.$refs.ganttScrollArea || document.querySelector('.gantt-scroll-area')
    },

    scrollGanttToDate(dateStr) {
      this.$nextTick(() => {
        const dayEl = document.querySelector(`.gantt-day[title="${dateStr}"]`)
        if (dayEl) {
          dayEl.scrollIntoView({ inline: 'start', block: 'nearest', behavior: 'smooth' })
        }
      })
    },

    _syncHighlight(dateStr) {
      if (!dateStr) return
      const m = this.$moment(dateStr, 'jYYYY/jMM/jDD')
      const monthKey = m.format('jYYYY/jMM')
      const day = parseInt(m.format('jD'))
      this.selectedMonthKey  = monthKey
      this.activeYear        = m.format('jYYYY')
      this.selectedWeekIndex = Math.min(3, Math.floor((day - 1) / 7))
      this.selectedDayDate   = null
    },

    ganttPrev() {
      if (!this.tempFromDate || !this.tempToDate) return
      const from = this.$moment(this.tempFromDate, 'jYYYY/jMM/jDD')
      const to   = this.$moment(this.tempToDate,   'jYYYY/jMM/jDD')
      const size = to.diff(from, 'days') + 1
      const newFrom = from.clone().subtract(size, 'days')
      const newTo   = to.clone().subtract(size, 'days')
      this.tempFromDate   = newFrom.format('jYYYY/jMM/jDD')
      this.tempToDate     = newTo.format('jYYYY/jMM/jDD')
      this.filterFromDate = this.tempFromDate
      this.filterToDate   = this.tempToDate
      this.deadlineFilter = null
      this._ensureYearCoversDate(newFrom)
      this._syncHighlight(this.tempFromDate)
      this.scrollGanttToDate(this.tempFromDate)
    },

    ganttNext() {
      if (!this.tempFromDate || !this.tempToDate) return
      const from = this.$moment(this.tempFromDate, 'jYYYY/jMM/jDD')
      const to   = this.$moment(this.tempToDate,   'jYYYY/jMM/jDD')
      const size = to.diff(from, 'days') + 1
      const newFrom = from.clone().add(size, 'days')
      const newTo   = to.clone().add(size, 'days')
      this.tempFromDate   = newFrom.format('jYYYY/jMM/jDD')
      this.tempToDate     = newTo.format('jYYYY/jMM/jDD')
      this.filterFromDate = this.tempFromDate
      this.filterToDate   = this.tempToDate
      this.deadlineFilter = null
      this._ensureYearCoversDate(newFrom)
      this._syncHighlight(this.tempFromDate)
      this.scrollGanttToDate(this.tempFromDate)
    },

    _ensureYearCoversDate(momentObj) {
      const y = momentObj.format('jYYYY')
      if (y !== this.activeYear || !this.fromDate || !this.fromDate.startsWith(y)) {
        this.activeYear = y
        this.fromDate = `${y}/01/01`
        this.toDate   = `${y}/12/29`
      }
    },

    resetDateFilter() {
      const now = this.$moment();
      const y = now.format('jYYYY');
      const today = now.format('jYYYY/jMM/jDD');
      this.fromDate = `${y}/01/01`;
      this.toDate = `${y}/12/29`;
      this.filterFromDate = null;
      this.filterToDate = null;
      this.tempFromDate = null;
      this.tempToDate = null;
      this.selectedMonthKey = null;
      this.activeYear = y;
      this.selectedWeekIndex = null;
      this.selectedDayDate = null;
      this.deadlineFilter = null;
      this.scrollGanttToDate(today);
    },

    filterByHeaderWeek(week) {
      const [year, month] = week.monthKey.split('/')
      const monthNum = parseInt(month)
      const daysInMonth = monthNum <= 6 ? 31 : monthNum <= 11 ? 30 : 29
      const startDay = week.weekIndex * 7 + 1
      const endDay = Math.min(startDay + 6, daysInMonth)
      this.fromDate = `${year}/${month}/${String(startDay).padStart(2, '0')}`
      this.toDate = `${year}/${month}/${String(endDay).padStart(2, '0')}`
      this.tempFromDate = this.fromDate
      this.tempToDate = this.toDate
      this.selectedMonthKey = week.monthKey
      this.selectedWeekIndex = week.weekIndex
      this.selectedDayDate = null
      this.deadlineFilter = null
    },

    goToToday() {
      const now = this.$moment()
      const today = now.format('jYYYY/jMM/jDD')
      this.activeYear      = now.format('jYYYY')
      this.selectedMonthKey = now.format('jYYYY/jMM')
      this.selectedDayDate  = today
      this.selectedWeekIndex = null
      this.tempFromDate   = today
      this.tempToDate     = today
      this.filterFromDate = today
      this.filterToDate   = today
      this.deadlineFilter = 'today'
      this.scrollGanttToDate(today)
    },

    goToCurrentWeek() {
      const now = this.$moment()
      const currentJYear  = now.format('jYYYY')
      const currentJMonth = now.format('jMM')
      const currentJDay   = parseInt(now.format('jD'))
      const monthNum      = parseInt(currentJMonth)
      const daysInMonth   = monthNum <= 6 ? 31 : monthNum <= 11 ? 30 : 29
      const weekIndex     = Math.min(3, Math.floor((currentJDay - 1) / 7))
      const startDay      = weekIndex * 7 + 1
      const endDay        = Math.min(startDay + 6, daysInMonth)
      const weekStart     = `${currentJYear}/${currentJMonth}/${String(startDay).padStart(2, '0')}`
      const weekEnd       = `${currentJYear}/${currentJMonth}/${String(endDay).padStart(2, '0')}`

      this.activeYear       = currentJYear
      this.selectedMonthKey = `${currentJYear}/${currentJMonth}`
      this.selectedWeekIndex = weekIndex
      this.selectedDayDate  = null
      this.tempFromDate     = weekStart
      this.tempToDate       = weekEnd
      this.filterFromDate   = weekStart
      this.filterToDate     = weekEnd
      this.deadlineFilter   = 'week'
      this.scrollGanttToDate(weekStart)
    },

    goToAll() {
      const currentJYear = this.$moment().format('jYYYY')
      this.activeYear     = currentJYear
      this.fromDate       = `${currentJYear}/01/01`
      this.toDate         = `${currentJYear}/12/29`
      this.tempFromDate   = null
      this.tempToDate     = null
      this.filterFromDate = null
      this.filterToDate   = null
      this.selectedMonthKey  = null
      this.selectedWeekIndex = null
      this.selectedDayDate   = null
      this.deadlineFilter    = null
      this.scrollGanttToDate(this.fromDate)
    },

    ganttGoToToday() {
      this.goToToday()
    }
  },

  created() {
    this._chartInstances = {};
    const saved = localStorage.getItem('managerAdminOverrides')
    if (saved) {
      const overrides = JSON.parse(saved)
      this.systems = this.systems.map(sys => ({
        ...sys,
        processes: sys.processes.map(p => {
          const key = String(p.id)
          return overrides[key] ? { ...p, ...overrides[key] } : p
        })
      }))
    }
    this.toggleCharts()
    localStorage.setItem('managerSystems', JSON.stringify(this.systems))

    const now = this.$moment()
    const currentJYear = now.format('jYYYY')
    const currentJMonth = now.format('jMM')
    const currentJDay = parseInt(now.format('jD'))
    const today = now.format('jYYYY/jMM/jDD')

    this.activeYear = currentJYear
    this.selectedMonthKey = `${currentJYear}/${currentJMonth}`

    // محاسبه هفته جاری
    const weekIndex = Math.min(3, Math.floor((currentJDay - 1) / 7))
    const monthNum = parseInt(currentJMonth)
    const daysInMonth = monthNum <= 6 ? 31 : monthNum <= 11 ? 30 : 29
    const weekStart = weekIndex * 7 + 1
    const weekEnd = Math.min(weekStart + 6, daysInMonth)
    const weekStartStr = `${currentJYear}/${currentJMonth}/${String(weekStart).padStart(2, '0')}`
    const weekEndStr = `${currentJYear}/${currentJMonth}/${String(weekEnd).padStart(2, '0')}`

    // تایم‌لاین کل سال (برای اسکرول)
    this.fromDate = `${currentJYear}/01/01`
    this.toDate = `${currentJYear}/12/29`

    // فیلد تاریخ روی هفته جاری
    this.tempFromDate   = weekStartStr
    this.tempToDate     = weekEndStr
    this.filterFromDate = weekStartStr
    this.filterToDate   = weekEndStr

    this.selectedWeekIndex = weekIndex
    this.deadlineFilter = 'week'

    this._initialScrollDate = weekStartStr
  },

  mounted() {
    this.$nextTick(() => {
      const tryScroll = () => {
        const target = this._initialScrollDate
        if (!target) return
        const dayEl = document.querySelector(`.gantt-day[title="${target}"]`)
        if (!dayEl) {
          requestAnimationFrame(tryScroll)
          return
        }
        this._initialScrollDate = null
        dayEl.scrollIntoView({ inline: 'start', block: 'nearest' })
      }
      tryScroll()
    })
  },

  watch: {
    filteredSystems() {
      this.visibleCount = this.pageSize;
      this.ganttWindowOffset = 0;
      if (this.showCharts && this.chartUseFilter) {
        this.$nextTick(() => this.initCharts());
      }
    },
    chartUseFilter() {
      if (this.showCharts) {
        this.$nextTick(() => this.initCharts());
      }
    },
    ganttHeaderMonths(months) {
      if (months.length > 0 && !this.selectedMonthKey) {
        this.selectedMonthKey = months[0].key;
        this.activeYear = months[0].key.split('/')[0];
      }
    }
  }
}
window.__mount && window.__mount()
</script>
<style scoped>
.card {
  border-radius: 12px;
}

.table {
  margin-bottom: 0;
}

h5, h6 {
  font-weight: 600;
}

/* ===== Stat Tags in Gantt Nav ===== */
.main-content {
  padding-left: 0;
}

.gantt-stat-row {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
  padding: 6px 0 4px;
  border-top: 1px solid #e9ecef;
  margin-top: 4px;
}

.gantt-stat-total {
  font-size: 12px;
  font-weight: 700;
  color: #1e3a5f;
  margin-left: 6px;
  padding: 4px 10px;
  background: #eaf0f8;
  border-radius: 20px;
}

.gantt-stat-tag {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 4px 10px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  border: 2px solid transparent;
  transition: all 0.15s ease;
  white-space: nowrap;
  user-select: none;
}
.gantt-stat-tag:hover { opacity: 0.85; transform: translateY(-1px); }

.gantt-stat-danger  { background: #fdecea; color: #922b21; border-color: #f5a9a1; }
.gantt-stat-warning { background: #fef9e7; color: #9a6a10; border-color: #f9e49a; }
.gantt-stat-info    { background: #eaf4fb; color: #1a5276; border-color: #a9d0f5; }
.gantt-stat-success { background: #eafaf1; color: #1a5c38; border-color: #a9dfbf; }

.gantt-stat-tag--active.gantt-stat-danger  { background: #922b21; color: #fff; }
.gantt-stat-tag--active.gantt-stat-warning { background: #9a6a10; color: #fff; }
.gantt-stat-tag--active.gantt-stat-info    { background: #1a5276; color: #fff; }
.gantt-stat-tag--active.gantt-stat-success { background: #1a5c38; color: #fff; }

.gantt-stat-range-filter {
  margin-right: auto;
  display: flex;
  gap: 4px;
  align-items: center;
}

.gantt-date-filter-inline {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: nowrap;
}

.gantt-date-filter-label {
  font-size: 12px;
  font-weight: 600;
  color: #546e7a;
  white-space: nowrap;
}

.gantt-date-input {
  width: 110px !important;
  min-width: 0;
  font-size: 12px !important;
  padding: 3px 8px !important;
  height: 30px !important;
}

.gantt-date-filter-inline .vpd-main {
  display: inline-flex;
  align-items: center;
}

.gantt-date-filter-inline .vpd-input-group {
  display: inline-flex;
  align-items: center;
  height: 30px;
}

.gantt-date-filter-inline .vpd-icon-btn {
  height: 30px;
  width: 30px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 4px 0 0 4px;
  background: #1e3a5f;
  cursor: pointer;
  flex-shrink: 0;
}

.gantt-date-filter-inline .vpd-input-group input {
  height: 30px !important;
  font-size: 12px !important;
  width: 100px !important;
  border-radius: 0 4px 4px 0;
  border: 1px solid #ced4da;
  border-right: none;
  padding: 2px 6px;
  direction: ltr;
  text-align: center;
}

.gantt-range-btn {
  padding: 3px 10px;
  border-radius: 14px;
  font-size: 11px;
  font-weight: 600;
  border: 1.5px solid #b0bec5;
  background: #f5f7fa;
  color: #546e7a;
  cursor: pointer;
  transition: all 0.15s ease;
  white-space: nowrap;
}
.gantt-range-btn:hover { background: #e3eaf2; border-color: #78909c; color: #1e3a5f; }
.gantt-range-btn--active { background: #1e3a5f; color: #fff; border-color: #1e3a5f; }

/* ===== Chart Scope Toggle ===== */
.chart-scope-toggle {
  display: inline-flex;
  border: 1px solid #ced4da;
  border-radius: 8px;
  overflow: hidden;
  font-size: 12px;
}
.chart-scope-btn {
  padding: 3px 12px;
  background: #f8f9fa;
  border: none;
  cursor: pointer;
  color: #555;
  transition: background 0.15s, color 0.15s;
  white-space: nowrap;
}
.chart-scope-btn:not(:last-child) { border-left: 1px solid #ced4da; }
.chart-scope-btn.active { background: #1e3a5f; color: #fff; }
.chart-scope-btn:not(.active):hover { background: #e3eaf2; }

/* ===== Filter Card ===== */
.filter-card {
  border: 1px solid #e2e8f0;
  box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}
.filter-label {
  font-size: 12px;
  font-weight: 600;
  color: #6c757d;
  margin-bottom: 4px;
  display: block;
}

/* ===== Gantt Card ===== */
.gantt-card {
  box-shadow: 0 2px 12px rgba(0,0,0,0.08);
  border: none;
}

/* ===== System Cards ===== */
.system-card {
  border-radius: 10px;
  border: 1px solid #d0dae6;
  transition: box-shadow 0.15s ease, border-color 0.15s ease;
}
.system-card:hover {
  box-shadow: 0 4px 16px rgba(30,58,95,0.10);
  border-color: #2d5986;
}
.domain-badge {
  background: #e8eef5;
  color: #1e3a5f;
  border-radius: 6px;
  padding: 4px 10px;
  font-size: 11px;
  font-weight: 700;
  white-space: nowrap;
  border: 1px solid #b8cce0;
}
.system-name {
  font-size: 14px;
  font-weight: 700;
  color: #1e3a5f;
}
.process-count-badge {
  border: 1px solid #ddd;
  font-size: 11px;
  color: #555;
}

/* ===== Charts Section ===== */
.charts-toggle-row {
  display: flex;
  justify-content: flex-start;
}
.charts-toggle-btn {
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
}
.charts-section {
  border: 1px solid #d0dae6;
}
.chart-box {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 12px;
  height: 300px;
  position: relative;
}
.chart-title {
  font-size: 13px;
  font-weight: 700;
  color: #1e3a5f;
  text-align: center;
  margin-bottom: 8px;
}

/* ===== Bale Button ===== */
.btn-bale {
  background: #6e3af5;
  border-color: #5a2ee0;
  color: #fff;
  font-weight: 600;
}
.btn-bale:hover {
  background: #5a2ee0;
  border-color: #4820c8;
  color: #fff;
}

/* ===== Load More ===== */
.load-more-btn {
  min-width: 240px;
  border-radius: 24px;
  padding: 10px 28px;
  font-weight: 700;
  background: #1e3a5f;
  border-color: #1e3a5f;
  box-shadow: 0 4px 12px rgba(30,58,95,0.30);
  transition: all 0.2s;
}
.load-more-btn:hover {
  transform: translateY(-2px);
  background: #152d4a;
  border-color: #152d4a;
  box-shadow: 0 6px 18px rgba(30,58,95,0.40);
}

/* ===== Gantt Event ===== */
.gantt-event-system-tag {
  display: inline-block;
  background: rgba(255,255,255,0.22);
  border: 1px solid rgba(255,255,255,0.4);
  border-radius: 3px;
  font-size: 8px;
  font-weight: 700;
  padding: 1px 4px;
  margin-bottom: 2px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 108px;
}

.gantt-event-title {
  font-size: 10px;
  font-weight: 700;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
  max-width: 108px;
}
.gantt-event-date {
  font-size: 10px;
  margin-top: 3px;
  opacity: 0.85;
}
/* ===== Gantt Navigation ===== */
.gantt-nav {
min-height: 50px;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 8px 10px;
  background: #f0f3f7;
  border: 1px solid #c5d0de;
  border-radius: 8px;
  margin-bottom: 8px;
}

.gantt-nav-info {
  flex: 1;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
}

.gantt-nav-range {
  font-size: 12px;
  font-weight: 600;
  color: #1e3a5f;
}

.gantt-nav-badge {
  font-size: 10px;
}

.gantt-nav-progress {
  width: 100%;
  max-width: 200px;
  border-radius: 2px;
}

.gantt-excel-header {
  display: flex;
  align-items: center;
  background: linear-gradient(135deg, #1e3a5f, #2d5986);
  color: #fff;
  border-radius: 8px;
  padding: 8px 12px;
  gap: 12px;
}

.gantt-year-nav {
  display: flex;
  align-items: center;
  gap: 4px;
}

.gantt-year-btn {
  background: rgba(255,255,255,0.25);
  border: none;
  color: #fff;
  font-size: 18px;
  font-weight: 700;
  width: 26px;
  height: 26px;
  border-radius: 50%;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  line-height: 1;
  transition: background 0.15s;
  padding: 0;
}
.gantt-year-btn:hover {
  background: rgba(255,255,255,0.45);
}

.gantt-year-box {
  background: #fff;
  color: #1e3a5f;
  font-weight: 900;
  font-size: 20px;
  border-radius: 6px;
  padding: 4px 10px;
  min-width: 60px;
  text-align: center;
  cursor: pointer;
  transition: opacity 0.15s;
}
.gantt-year-box:hover {
  opacity: 0.8;
}

.gantt-clickable {
  cursor: pointer;
  transition: filter 0.15s;
}
.gantt-clickable:hover {
  filter: brightness(1.15);
}

.gantt-header-text {
  flex: 1;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
}

.gantt-header-title {
  font-weight: 700;
  font-size: 15px;
}

.gantt-header-sub {
  font-size: 12px;
  opacity: 0.9;
}

.gantt-header-spacer {
  min-width: 80px;
}

/* ===== ساختار اصلی گانت ===== */
.gantt-main {
  display: flex;
  border-top: 2px solid #2d5986;
  overflow: hidden;
}

.gantt-left-col {
  display: flex;
  flex-direction: column;
  flex-shrink: 0;
  border-left: 1px solid #152d4a;
  z-index: 2;
}

.gantt-scroll-area {
  flex: 1;
  overflow-x: auto;
  overflow-y: visible;
  min-width: 0;
}


.gantt-year-merged-col {
  width: 36px;
  min-width: 36px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 6px;
  background: linear-gradient(180deg, #1e3a5f 0%, #2d5986 100%);
  color: #fff;
  border-left: 1px solid #152d4a;
  padding: 6px 0;
}

.gantt-year-btn-v {
  background: rgba(255,255,255,0.22);
  border: none;
  color: #fff;
  font-size: 11px;
  font-weight: 900;
  width: 22px;
  height: 22px;
  border-radius: 50%;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: background 0.15s;
  padding: 0;
  line-height: 1;
  flex-shrink: 0;
}
.gantt-year-btn-v:hover {
  background: rgba(255,255,255,0.45);
}

.gantt-year-box-v {
  background: #fff;
  color: #1e3a5f;
  font-weight: 900;
  font-size: 12px;
  border-radius: 4px;
  padding: 4px 3px;
  text-align: center;
  cursor: pointer;
  transition: opacity 0.15s;
  writing-mode: vertical-rl;
  text-orientation: mixed;
  transform: rotate(180deg);
  letter-spacing: 1px;
}
.gantt-year-box-v:hover {
  opacity: 0.8;
}

.gantt-date-rows-col {
  flex: 1;
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.gantt-date-row {
  display: flex;
  min-width: max-content;
}

.gantt-wrapper {
  overflow: hidden;
}

.gantt-header,
.gantt-row {
  display: flex;
}

.gantt-title-col {
  width: 36px;
  min-width: 36px;
  padding: 4px 0;
  border-left: 1px solid #ddd;
  display: flex;
  align-items: center;
  justify-content: center;
}

.gantt-calendar {
  display: flex;
}

.gantt-month-row {
  background: #1e3a5f;
  color: #fff;
  font-weight: 700;
  font-size: 13px;
  border-bottom: 1px solid #152d4a;
}

.gantt-month-row .gantt-title-col {
  background: #1e3a5f;
  border-left-color: #152d4a;
}

.gantt-year-label {
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 15px;
  font-weight: 800;
  letter-spacing: 1px;
  color: #fff;
}

.gantt-month-strip {
  display: flex;
}

.gantt-week-strip {
  display: flex;
}

.gantt-month-cell {
  flex: none;
  border-right: 2px solid #152d4a;
  text-align: center;
  padding: 6px 2px;
  overflow: hidden;
  white-space: nowrap;
  cursor: pointer;
  transition: background 0.15s;
  font-size: 12px;
}

.gantt-month-cell:hover {
  background: #2d5986;
}

.gantt-month-cell.gantt-month-selected {
  background: #f0b429;
  color: #1e3a5f;
  font-weight: 800;
}

.gantt-week-row {
  background: #2d5986;
  color: #fff;
  font-weight: 600;
  font-size: 11px;
  border-bottom: 1px solid #234570;
}

.gantt-week-row .gantt-title-col {
  background: #2d5986;
  border-left-color: #234570;
}

.gantt-week-cell {
  flex: none;
  border-right: 1px solid #234570;
  text-align: center;
  padding: 4px 2px;
  overflow: hidden;
  white-space: nowrap;
  cursor: pointer;
  transition: background 0.15s;
}

.gantt-week-cell:hover {
  background: #3a6fa8;
}

.gantt-week-cell.gantt-week-selected {
  background: #f0b429;
  color: #1e3a5f;
  font-weight: 800;
}

.gantt-day-row {
  background: #f0f3f7;
  border-bottom: 2px solid #2d5986;
}

.gantt-day-name {
  font-weight: 600;
  color: #1e3a5f;
  font-size: 10px;
}

.gantt-day {
  border-left: 1px solid #eee;
  text-align: center;
  font-size: 11px;
  padding: 5px;
  cursor: pointer;
  transition: background 0.15s;
}

.gantt-day:hover {
  background: #dce8f7;
}

.gantt-day.gantt-day-selected {
  background: #f0b429;
  color: #1e3a5f;
  font-weight: 700;
}

.gantt-empty-wrapper {
  position: relative;
  height: 80px;
}

.gantt-empty {
  position: sticky;
  right: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 24px 32px;
  color: #888;
  font-size: 14px;
  border-top: 1px solid #eee;
}

.gantt-body {
  position: relative;
  height: 55px;
  border-top: 1px solid #eee;

  background-image:
    repeating-linear-gradient(
      to left,
      #f5f5f5,
      #f5f5f5 1px,
      transparent 1px,
      transparent 45px
    );
}

.gantt-event {
  position: absolute;
  top: 8px;

  width: 120px;
  min-height: 35px;

  padding: 4px;

  background: #e8f0ff;
  border: 1px solid #0d6efd;
  border-radius: 6px;
}

.gantt-event .badge {
  cursor: pointer;
}
.gantt-event {
  position: absolute;
  top: 8px;
  width: 120px;
  min-height: 55px;
  padding: 5px 6px;
  border-radius: 8px;
  border: 2px solid;
  transition: all 0.2s ease;
  cursor: pointer;
  box-shadow: 0 1px 3px rgba(0,0,0,0.1);
  display: flex;
  flex-direction: column;
  gap: 1px;
}

.gantt-event:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 8px rgba(0,0,0,0.15);
  z-index: 10;
}

.gantt-event .badge {
  cursor: pointer;
  font-size: 10px;
}

.gantt-body {
  position: relative;
  height: 65px;
  border-top: 1px solid #eee;
  background-image: repeating-linear-gradient(
    to left,
    #f5f5f5,
    #f5f5f5 1px,
    transparent 1px,
    transparent 45px
  );
}
.modal-content {
  border-radius: 15px;
}

.modal-header {
  background: linear-gradient(135deg, #1e3a5f 0%, #2d5986 100%);
  color: white;
  border-radius: 15px 15px 0 0;
}

.modal-header .close {
  color: white;
  opacity: 1;
}

.b-table td {
  vertical-align: middle;
}

/* ===== Gantt Two-Column Title ===== */
.gantt-title-split {
  display: flex !important;
  padding: 0 !important;
  overflow: hidden;
}

.gantt-event-sub-col {
  width: 120px;
  min-width: 120px;
  padding: 6px 5px;
  border-left: 1px solid #c5d0de;
  background: #f5f8fc;
  display: flex;
  align-items: flex-start;
  overflow: hidden;
}

.gantt-project-sub-col {
  flex: 1;
  padding: 6px 5px;
  display: flex;
  align-items: center;
  overflow: hidden;
}

.gantt-sub-header {
  background: #e0eaf5;
  color: #1e3a5f;
  font-weight: 700;
  font-size: 12px;
  justify-content: center;
  align-items: center;
}

.gantt-event-sub-active {
  background: #dce8f7;
  border-top: 2px solid #2d5986;
  align-items: flex-start;
  padding-top: 8px;
}

.gantt-event-sub-name {
  font-size: 11px;
  font-weight: 700;
  color: #1e3a5f;
  white-space: normal;
  word-break: break-word;
  line-height: 1.4;
}

.gantt-project-sub-name {
  font-size: 11px;
  color: #333;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  display: block;
  width: 100%;
}

.gantt-row-group-start {
  border-top: 2px solid #b8cce0;
}

.gantt-row-group-end {
  border-bottom: 1px solid #d0dae6;
}

/* ===== Master Event/Project Rows ===== */
.gantt-day-label {
  font-size: 11px;
  font-weight: 600;
  color: #555;
  display: flex;
  align-items: center;
  justify-content: center;
}

.gantt-master-row {
  border-top: 2px solid #2d5986;
}

.gantt-master-label {
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 800;
  font-size: 12px;
  color: #1e3a5f;
  background: #dce8f7;
  border-left: 3px solid #2d5986;
  writing-mode: vertical-rl;
  text-orientation: mixed;
  transform: rotate(180deg);
  letter-spacing: 2px;
  padding: 8px 0;
}

.gantt-master-event-body {
  position: relative;
  height: 50px;
  border-top: 1px solid #eee;
  background-image: repeating-linear-gradient(
    to left, #f5f5f5, #f5f5f5 1px, transparent 1px, transparent 45px
  );
}

.gantt-system-bar {
  position: absolute;
  top: 8px;
  height: 30px;
  min-width: 80px;
  padding: 4px 8px;
  background: #1e3a5f;
  color: #fff;
  border-radius: 6px;
  font-size: 10px;
  font-weight: 700;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 150px;
  cursor: default;
  box-shadow: 0 1px 4px rgba(0,0,0,0.2);
}

.gantt-master-project-body {
  position: relative;
  border-top: 2px solid #2d5986;
  background-image: repeating-linear-gradient(
    to left, #f5f5f5, #f5f5f5 1px, transparent 1px, transparent 45px
  );
}
.btn-sm, .btn-group-sm > .btn {
    padding: 0.2rem 1rem;
}
</style>