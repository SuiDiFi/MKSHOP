import { ElMessage } from 'element-plus';

/**
 * 行内快捷改值（对齐 KASUSHOU 列表页 row.xxxEdit 机制：非编辑态不插输入框，
 * 点击值/edit 图标进入编辑态，回车/失焦提交，值不变不发请求，成功后不整表刷新）。
 *
 * 用法（列表页 script setup 内）：
 *   const { vFocus, startInline, commitInline, copyText } = useInlineEdit(goodsModify);
 * 模板：
 *   <el-input v-if="row.sortEdit" v-model="row.sortDraft" v-focus @keyup.enter="commitInline(row,'sort')" @blur="commitInline(row,'sort')" />
 *   <span v-else class="inline-value" @click="startInline(row,'sort')">{{ row.sort }}</span>
 * 注意：row 必须是响应式对象（表格行直接来自接口数组时 reactive 代理已覆盖）。
 */
const FIELD_RULES = {
  sort: { type: 'integer', min: 0, max: 999999, label: '排序' },
  stock_num: { type: 'integer', min: 0, max: 999999, label: '库存' },
  real_price: { type: 'decimal', min: 0, max: 99999999, precision: 2, label: '售价' },
};

function validateDraft(field, draft) {
  const rule = FIELD_RULES[field];
  if (!rule) return true;
  if (rule.type === 'integer' && !/^\d+$/.test(draft)) {
    ElMessage.warning(`${rule.label}必须为非负整数`);
    return false;
  }
  if (rule.type === 'decimal' && !/^\d+(\.\d+)?$/.test(draft)) {
    ElMessage.warning(`${rule.label}必须为有效数字`);
    return false;
  }
  const value = Number(draft);
  if (!Number.isFinite(value) || value < rule.min || value > rule.max) {
    ElMessage.warning(`${rule.label}超出允许范围`);
    return false;
  }
  if (rule.precision !== undefined) {
    const precision = draft.includes('.') ? draft.split('.')[1].length : 0;
    if (precision > rule.precision) {
      ElMessage.warning(`${rule.label}最多保留 ${rule.precision} 位小数`);
      return false;
    }
  }
  return true;
}

export function useInlineEdit(modifyFn) {
  /** 行内编辑输入框自动聚焦并选中，便于直接覆盖输入 */
  const vFocus = {
    mounted: (el) => {
      const input = el.querySelector('input');
      input?.focus();
      input?.select();
    },
  };

  function startInline(row, field) {
    if (row[`${field}Saving`]) return;
    row[`${field}Draft`] = row[field];
    row[`${field}Edit`] = true;
  }

  async function commitInline(row, field) {
    if (!row[`${field}Edit`] || row[`${field}Saving`]) return false;
    const draft = String(row[`${field}Draft`] ?? '').trim();
    if (draft === String(row[field] ?? '')) {
      row[`${field}Edit`] = false;
      return true;
    }
    if (draft === '' || !validateDraft(field, draft)) return false;

    row[`${field}Saving`] = true;
    try {
      await modifyFn(row.id, field, draft);
      row[field] = draft;
      row[`${field}Edit`] = false;
      ElMessage.success('已更新');
      return true;
    } catch (error) {
      // 保留编辑态与用户输入，原值不变，便于修正后重试。
      row[`${field}Edit`] = true;
      return false;
    } finally {
      row[`${field}Saving`] = false;
    }
  }

  async function copyText(text) {
    if (!text) return;
    try {
      await navigator.clipboard.writeText(String(text));
      ElMessage.success('复制成功');
    } catch (error) {
      ElMessage.error('复制失败，请手动复制');
    }
  }

  return { vFocus, startInline, commitInline, copyText };
}
