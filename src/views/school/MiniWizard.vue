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
.mini-wizard { display: flex; flex-direction: column; align-items: center; gap: 4px; }

.mw-track { display: flex; align-items: center; }
.mw-step-wrap { display: flex; align-items: center; }

.mw-dot {
  width: 22px; height: 22px;
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 10px; font-weight: bold; flex-shrink: 0;
}
.mw-idle     { background: #e0e0e0; color: #888; }
.mw-done     { background: #28a745; color: #fff; }
.mw-active   { background: #0055a5; color: #fff; box-shadow: 0 0 0 3px rgba(0,85,165,0.2); }
.mw-rejected { background: #dc3545; color: #fff; }

.mw-line { width: 20px; height: 2px; background: #e0e0e0; flex-shrink: 0; }
.mw-line.mw-line-done { background: #28a745; }

.mw-label { font-size: 10px; color: #555; white-space: nowrap; }

.mw-badge { display: inline-block; padding: 3px 8px; border-radius: 10px; font-size: 10px; font-weight: bold; }
.mw-cancelled { background: #e2e3e5; color: #383d41; }
.mw-returned  { background: #fff3cd; color: #856404; }
</style>
