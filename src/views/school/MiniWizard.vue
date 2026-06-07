<template>
  <div class="mini-wizard">
    <template v-if="req.status === 'cancelled'">
      <span class="mw-badge mw-cancelled">لغو شده</span>
    </template>
    <template v-else-if="req.status === 'returned' && req.currentStep === 0">
      <span class="mw-badge mw-returned">بازگشت داده شده</span>
    </template>
    <template v-else>
      <div class="mw-track">
        <div v-for="(label, i) in steps" :key="i" class="mw-step-wrap">
          <div :class="['mw-dot', dotClass(i)]" :title="label">{{ dotSymbol(i) }}</div>
          <div v-if="i < 2" :class="['mw-line', lineClass(i)]"></div>
        </div>
      </div>
      <div class="mw-label">{{ activeLabel }}</div>
    </template>
  </div>
</template>

<script>
const STEPS = ['مدیر مستقیم', 'مدیر پروژه', 'حراست']

export default {
  name: 'MiniWizard',
  props: { req: { type: Object, required: true } },
  data() {
    return { steps: STEPS }
  },
  computed: {
    activeLabel() {
      const { status, currentStep } = this.req
      if (status === 'approved')                        return STEPS[2]
      if (status === 'cancelled')                       return 'لغو شده'
      if (status === 'returned' && currentStep === 0)   return 'بازگشت داده شده'
      return STEPS[Math.min(currentStep, 2)]
    },
  },
  methods: {
    dotClass(i) {
      const { status, currentStep } = this.req
      if (status === 'approved')  return 'mw-done'
      if (status === 'pending') {
        if (i < currentStep)      return 'mw-done'
        if (i === currentStep)    return 'mw-active'
      }
      if (status === 'rejected') {
        if (i < currentStep)      return 'mw-done'
        if (i === currentStep)    return 'mw-rejected'
      }
      return 'mw-idle'
    },
    lineClass(i) {
      const { status, currentStep } = this.req
      if (status === 'approved' || i < currentStep) return 'mw-line-done'
      return ''
    },
    dotSymbol(i) {
      const c = this.dotClass(i)
      if (c === 'mw-done')     return '✓'
      if (c === 'mw-rejected') return '✗'
      return String(i + 1)
    },
  },
}
</script>

<style scoped>
.mini-wizard {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 5px;
}

.mw-track { display: flex; align-items: center; }
.mw-step-wrap { display: flex; align-items: center; }

.mw-dot {
  width: 24px; height: 24px;
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 10px; font-weight: bold; flex-shrink: 0;
  transition: all 0.2s;
}
.mw-idle     { background: #e2e8f0; color: #94a3b8; }
.mw-done     { background: #10b981; color: #fff; }
.mw-active   { background: #1565c0; color: #fff; box-shadow: 0 0 0 3px rgba(21,101,192,0.2); }
.mw-rejected { background: #ef4444; color: #fff; }

.mw-line { width: 18px; height: 2px; background: #e2e8f0; flex-shrink: 0; transition: background 0.2s; }
.mw-line.mw-line-done { background: #10b981; }

.mw-label { font-size: 10px; color: #64748b; white-space: nowrap; }

.mw-badge {
  display: inline-block;
  padding: 3px 10px;
  border-radius: 20px;
  font-size: 10px;
  font-weight: bold;
}
.mw-cancelled { background: #f3f4f6; color: #6b7280; }
.mw-returned  { background: #fef3c7; color: #92400e; }
</style>
