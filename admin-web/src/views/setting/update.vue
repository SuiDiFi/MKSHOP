<template>
  <mks-page>
    <template #alert>
      「系统更新」用于发布新版本：上传更新包（zip，内含 manifest.txt 清单）→ 校验 → 确认更新。更新前自动备份到 runtime/backup/，失败自动回滚。红线：更新包只覆盖白名单路径（app/ config/ route/ mks/ public/ deploy/sql/upgrade/ composer.* build-info.json think tests/），不含 .env、数据库、runtime。
    </template>

    <template #toolbar>
      <el-button size="small" type="primary" @click="loadInfo">刷新版本</el-button>
    </template>

    <!-- 当前版本 -->
    <el-card shadow="never" class="info-card">
      <template #header><b>当前版本</b></template>
      <el-descriptions :column="3" border size="small">
        <el-descriptions-item label="构建版本">{{ info.commit || '（未写入 build-info）' }}</el-descriptions-item>
        <el-descriptions-item label="构建时间">{{ formatTime(info.built_at) }}</el-descriptions-item>
        <el-descriptions-item label="数据库迁移">{{ info.db_migration_version || '无' }}</el-descriptions-item>
      </el-descriptions>
    </el-card>

    <!-- 上传 + 校验 -->
    <el-card shadow="never" class="info-card">
      <template #header><b>上传更新包</b></template>
      <el-upload :show-file-list="false" :http-request="doValidate" accept=".zip">
        <el-button type="success">选择更新包（zip）</el-button>
      </el-upload>
      <div v-if="pending" class="pending-line">
        待确认：<b>{{ pending }}</b>
        <el-tag v-if="validateResult" size="small" type="success" style="margin-left:8px">{{ validateResult.version || '' }} · {{ validateResult.files }} 个文件</el-tag>
        <el-popconfirm title="确认执行更新？更新前会自动备份，失败自动回滚。" @confirm="doApply">
          <template #reference><el-button type="warning" :loading="applying">确认更新</el-button></template>
        </el-popconfirm>
      </div>
    </el-card>

    <!-- 更新备份 -->
    <el-card shadow="never" class="info-card">
      <template #header><b>更新备份（runtime/backup/）</b></template>
      <el-table :data="backups" border v-loading="loadingBackups" size="small">
        <template #empty><mks-empty text="还没有更新备份" hint="执行更新成功后自动生成快照" /></template>
        <el-table-column prop="name" label="备份名" min-width="200" />
        <el-table-column label="时间" width="180">
          <template #default="{ row }">{{ formatTime(row.time) }}</template>
        </el-table-column>
      </el-table>
    </el-card>
  </mks-page>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { ElMessage } from 'element-plus';
import service from '@/utils/request';
import mksPage from '@/components/mksPage.vue';
import mksEmpty from '@/components/mksEmpty.vue';

const info = ref({ commit: '', built_at: 0, db_migration_version: '' });
const pending = ref('');
const validateResult = ref(null);
const applying = ref(false);
const backups = ref([]);
const loadingBackups = ref(false);

function formatTime(ts) {
  return ts ? new Date(ts * 1000).toLocaleString('zh-CN', { hour12: false }) : '-';
}

async function loadInfo() {
  const res = await service.get('/index.php', { params: { s: '/admin/update/info' } });
  info.value = res.data || {};
}

async function doValidate(options) {
  const file = options.file;
  if (file.size > 60 * 1024 * 1024) {
    ElMessage.error('更新包不能超过 60MB');
    return;
  }
  const fd = new FormData();
  fd.append('file', file);
  const res = await service.post('/index.php', fd, { params: { s: '/admin/update/validate' } });
  validateResult.value = res.data || null;
  pending.value = res.data?.pending || '';
  ElMessage.success(res.msg || '校验通过');
}

async function doApply() {
  applying.value = true;
  try {
    const res = await service.post('/index.php', { pending: pending.value }, {
      params: { s: '/admin/update/apply' },
      headers: { 'Content-Type': 'application/json' },
    });
    ElMessage.success(res.msg || '更新完成');
    pending.value = '';
    validateResult.value = null;
    loadInfo();
    loadBackups();
  } finally {
    applying.value = false;
  }
}

async function loadBackups() {
  loadingBackups.value = true;
  try {
    const res = await service.get('/index.php', { params: { s: '/admin/update/backups' } });
    backups.value = res.data?.list || [];
  } finally {
    loadingBackups.value = false;
  }
}

onMounted(() => {
  loadInfo();
  loadBackups();
});
</script>

<style scoped>
.info-card { margin-bottom: 12px; }
.pending-line { margin-top: 10px; }
</style>
