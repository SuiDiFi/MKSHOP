<template>
  <div class="mks-query-form">
    <!-- 不设 label-width=0：那会把标签宽度压成 0，导致中文标签逐字竖排 -->
    <el-form :model="model" inline label-width="100px" @submit.prevent>
      <!-- 默认只显示前 3 项；展开后显示全部高频项和更多筛选项 -->
      <div class="query-short" :class="{ 'is-expanded': expanded }">
        <slot name="short" />
      </div>

      <!-- 折叠区：仅在展开时渲染 -->
      <template v-if="expanded">
        <slot name="more" />
      </template>

      <el-form-item>
        <el-button type="primary" :loading="loading" @click="$emit('search')">
          <mks-icon name="search-line" class="btn-ico" /> 查询
        </el-button>
        <el-button @click="$emit('reset')">
          <mks-icon name="refresh-line" class="btn-ico" /> 重置
        </el-button>
        <!-- 对方文案是「展开 / 合并」（不是"收起"） -->
        <span v-if="hasMore" class="mks-fold-btn" :class="{ 'is-open': expanded }" @click="expanded = !expanded">
          {{ expanded ? '合并' : '展开' }}<mks-icon name="arrow-up-s-line" :size="14" />
        </span>
      </el-form-item>
    </el-form>
  </div>
</template>

<script setup>
/**
 * 列表页查询区（对齐 KASUSHOU：默认只显示 3 项，其余折叠；按钮文案「展开/合并」）
 * 用法：把高频筛选放 #short，其余放 #more
 */
import { ref, computed, useSlots } from 'vue';
import mksIcon from '@/components/mksIcon.vue';

defineProps({
  model: { type: Object, required: true },
  loading: { type: Boolean, default: false },
});
defineEmits(['search', 'reset']);

const slots = useSlots();
const expanded = ref(false);
const hasMore = computed(() => !!slots.more || !!slots.short);
</script>

<style scoped>
.mks-query-form {
  padding: 16px 16px 4px;
  margin-bottom: 12px;
  background: var(--mks-bg-white);
  border: 1px solid var(--mks-border-light);
  border-radius: var(--mks-radius-panel);
}
.query-short {
  display: contents;
}
.query-short:not(.is-expanded) :deep(.el-form-item:nth-child(n + 4)) {
  display: none;
}
.mks-query-form :deep(.el-form-item) {
  width: 316px;
  margin-right: 12px;
  margin-bottom: 12px;
}
.mks-query-form :deep(.el-form-item:last-child) {
  width: auto;
}
.mks-query-form :deep(.el-form-item__content) {
  width: 100%;
}
.mks-query-form :deep(.el-form-item__content > .el-input),
.mks-query-form :deep(.el-form-item__content > .el-select),
.mks-query-form :deep(.el-form-item__content > .el-date-editor) {
  width: 100%;
}
.mks-query-form :deep(.el-form-item__label) {
  /* 标签不折行（对方查询区标签都是单行） */
  white-space: nowrap;
  color: var(--mks-text-secondary);
}
.btn-ico {
  margin-right: 4px;
}
.mks-fold-btn {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  margin-left: 10px;
  vertical-align: middle;
  color: var(--mks-primary);
  cursor: pointer;
  user-select: none;
}
.mks-fold-btn i {
  transition: transform 0.3s;
}
.mks-fold-btn.is-open i {
  transform: rotate(180deg);
}
</style>
