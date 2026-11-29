<template>
  <mks-page>
    <template #alert>
      商品需挂在一个分类下才能上架，排序值决定前台展示顺序（可直接在表格里改）；快捷入口：
      <a class="quick-link" @click="goCfg('/goods/list')">商品列表</a>·
      <a class="quick-link" @click="goCfg('/goods/cardstock')">卡密库存</a>
    </template>

    <template #toolbar>
      <el-button size="small" type="primary" @click="openForm()">新增分类</el-button>
      <el-button size="small" plain @click="load">刷新</el-button>
    </template>

      <el-table :data="tree" border row-key="id" v-loading="loading"
        :tree-props="{ children: 'children' }" default-expand-all>
        <template #empty><mks-empty text="还没有商品分类" hint="先建一个顶级分类，商品才能归类上架" /></template>
        <el-table-column label="ID" width="96">
          <template #default="{ row }">
            <span>{{ row.id }}</span>
            <el-link underline="never" class="cell-copy" title="复制ID" @click="copyText(row.id)">
              <mks-icon name="file-copy-line" :size="14" />
            </el-link>
          </template>
        </el-table-column>
        <el-table-column label="分类名称" min-width="220">
          <template #default="{ row }">
            <span :style="{ color: row.color || '' }">{{ row.name }}</span>
            <el-tag v-if="row.badge" size="small" style="margin-left: 4px">{{ row.badge }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column label="状态" width="90">
          <template #default="{ row }">
            <el-switch v-model="row.status" :active-value="1" :inactive-value="0"
              @change="(v) => doModify(row, 'status', v)" />
          </template>
        </el-table-column>
        <el-table-column prop="goods_num" label="商品数" width="90" />
        <el-table-column label="排序" width="80">
          <template #default="{ row }">
            <!-- 行内快捷改值（原常显输入框改为参考侧 row.xxxEdit 机制） -->
            <el-input v-if="row.sortEdit" v-model="row.sortDraft" v-focus size="small" style="width: 60px" :loading="row.sortSaving" :disabled="row.sortSaving"
              @keyup.enter="commitInline(row, 'sort')" @blur="commitInline(row, 'sort')" />
            <span v-else class="inline-value" @click="startInline(row, 'sort')">{{ row.sort }}</span>
          </template>
        </el-table-column>
        <el-table-column label="操作" width="140" fixed="right">
          <template #default="{ row }">
            <el-button link type="primary" @click="openForm(row)">编辑</el-button>
            <el-button link type="success" @click="openForm(null, row.id)">加子级</el-button>
            <el-popconfirm title="确定删除？（有子级/挂有商品时不可删）" @confirm="doDelete(row.id)">
              <template #reference><el-button link type="danger">删除</el-button></template>
            </el-popconfirm>
          </template>
        </el-table-column>
      </el-table>
    </mks-page>

    <el-dialog v-model="formVisible" :title="form.id ? '编辑分类' : '新增分类'" width="500px">
      <el-form :model="form" label-width="80px">
        <el-form-item label="上级分类">
          <el-tree-select v-model="form.pid" :data="tree" check-strictly clearable
            node-key="id" :props="{ label: 'name', value: 'id', children: 'children' }"
            placeholder="不选=顶级分类" style="width: 100%" />
        </el-form-item>
        <el-form-item label="名称" required><el-input v-model="form.name" maxlength="100" /></el-form-item>
        <el-form-item label="简称"><el-input v-model="form.short_name" /></el-form-item>
        <el-form-item label="颜色"><el-color-picker v-model="form.color" /></el-form-item>
        <el-form-item label="排序"><el-input-number v-model="form.sort" :min="0" /></el-form-item>
        <el-form-item label="状态"><el-switch v-model="form.status" :active-value="1" :inactive-value="0" /></el-form-item>
        <el-form-item label="图片"><el-input v-model="form.img" placeholder="图片 URL" /></el-form-item>
        <el-form-item label="角标文本"><el-input v-model="form.badge" /></el-form-item>
        <el-form-item label="跳转链接">
          <el-switch v-model="form.is_jump_url" :active-value="1" :inactive-value="0" />
          <el-input v-if="form.is_jump_url" v-model="form.jump_url" placeholder="外部链接" style="margin-top: 6px" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="formVisible = false">取消</el-button>
        <el-button type="primary" :loading="saving" @click="doSave">确定</el-button>
      </template>
    </el-dialog>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { ElMessage } from 'element-plus';
import { categoryList, categoryCreate, categorySave, categoryDelete, categoryModify } from '@/api';
import mksPage from '@/components/mksPage.vue';
import mksEmpty from '@/components/mksEmpty.vue';
import mksIcon from '@/components/mksIcon.vue';
import { useInlineEdit } from '@/utils/inlineEdit';

const router = useRouter();
const goCfg = (p) => router.push(p);

const loading = ref(false);
const saving = ref(false);
const tree = ref([]);
const formVisible = ref(false);
const emptyForm = () => ({
  id: 0, pid: 0, name: '', short_name: '', color: '', sort: 100, status: 1,
  img: '', badge: '', is_jump_url: 0, jump_url: '',
});
const form = reactive(emptyForm());

async function load() {
  loading.value = true;
  try {
    const res = await categoryList();
    tree.value = res.data || [];
  } finally {
    loading.value = false;
  }
}

function openForm(row, pid = 0) {
  Object.assign(form, emptyForm());
  form.pid = pid || 0;
  if (row) {
    Object.assign(form, row);
    form.is_jump_url = row.is_jump_url || 0;
    form.jump_url = row.jump_url || '';
  }
  formVisible.value = true;
}

async function doSave() {
  if (!form.name) return ElMessage.warning('请填写分类名称');
  saving.value = true;
  try {
    if (form.id) {
      await categorySave(form.id, { ...form });
    } else {
      const { id, ...payload } = form;
      await categoryCreate(payload);
    }
    ElMessage.success('保存成功');
    formVisible.value = false;
    load();
  } finally {
    saving.value = false;
  }
}

async function doModify(row, field, value) {
  await categoryModify(row.id, field, value);
  ElMessage.success('已更新');
}

const { vFocus, startInline, commitInline, copyText } = useInlineEdit(categoryModify);

async function doDelete(id) {
  await categoryDelete(id);
  ElMessage.success('已删除');
  load();
}

onMounted(load);
</script>

<style scoped>
.quick-link { color: var(--mks-primary); cursor: pointer; }
</style>
