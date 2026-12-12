<template>
  <mks-page>
    <template #alert>
      「系统更新」用于发布新版本：本地包上传或 GitHub 在线拉取 → 校验 → 确认更新。更新前自动备份到 runtime/backup/，失败自动回滚。红线：更新包只覆盖白名单路径（app/ config/ route/ mks/ public/ deploy/sql/upgrade/ composer.* build-info.json think tests/），不含 .env、数据库、runtime。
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

    <!-- GitHub 在线更新 -->
    <el-card shadow="never" class="info-card">
      <template #header><b>GitHub 在线更新</b></template>
      <el-form label-width="120px" size="small" class="gh-form">
        <el-form-item label="仓库地址">
          <el-input v-model="ghRepo" placeholder="https://github.com/owner/repo" clearable style="max-width:420px" />
        </el-form-item>
        <el-form-item label="访问令牌">
          <el-input v-model="ghToken" type="password" show-password placeholder="私有仓库必填；公开仓库可留空" clearable style="max-width:420px" />
          <div class="gh-hint">令牌保存在服务器 runtime 目录，仅本页可查看/移除；公开仓库无需填写。</div>
        </el-form-item>
        <el-form-item>
          <el-button type="primary" :loading="ghChecking" @click="doGithubCheck">检查新版本</el-button>
          <el-button :loading="ghCfgLoading" @click="loadGithubCfg">读取已保存配置</el-button>
          <el-button type="success" :loading="ghDownloading" @click="doGithubDownload">下载并校验</el-button>
          <el-button v-if="ghCfg.token_set" type="danger" plain @click="doGithubCfgRemove">移除配置</el-button>
        </el-form-item>
      </el-form>
      <el-alert v-if="ghResult" :type="ghResult.has_new ? 'warning' : 'success'" :closable="false" show-icon class="gh-result">
        <template #title>
          最新版本 <b>{{ ghResult.tag || '-' }}</b>（当前 {{ ghResult.current || '未知' }}）·
          <span v-if="ghResult.has_new">有新版本，可下载</span>
          <span v-else>已是最新</span>
        </template>
      </el-alert>
      <div v-if="pending && validateResult" class="pending-line">
        已下载待确认：<b>{{ pending }}</b>
        <el-tag size="small" type="success" style="margin-left:8px">{{ validateResult.version || '' }} · {{ validateResult.files }} 个文件</el-tag>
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
import { ElMessage, ElMessageBox } from 'element-plus';
import service from '@/utils/request';
import mksPage from '@/components/mksPage.vue';
import mksEmpty from '@/components/mksEmpty.vue';

const info = ref({ commit: '', built_at: 0, db_migration_version: '' });
const pending = ref('');
const validateResult = ref(null);
const applying = ref(false);
const backups = ref([]);
const loadingBackups = ref(false);

const ghRepo = ref('');
const ghToken = ref('');
const ghCfg = ref({ repo_url: '', token_set: false });
const ghCfgLoading = ref(false);
const ghChecking = ref(false);
const ghDownloading = ref(false);
const ghResult = ref(null);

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
    ghResult.value = null;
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

// ── GitHub 在线更新 ──

async function loadGithubCfg() {
  ghCfgLoading.value = true;
  try {
    const res = await service.get('/index.php', { params: { s: '/admin/update/github_cfg' } });
    ghCfg.value = res.data || { repo_url: '', token_set: false };
    ghRepo.value = ghCfg.value.repo_url || '';
    if (ghCfg.value.token_set) {
      ghToken.value = '';
    }
  } finally {
    ghCfgLoading.value = false;
  }
}

async function ghPost(path, data) {
  return service.post('/index.php', data, {
    params: { s: path },
    headers: { 'Content-Type': 'application/json' },
  });
}

async function doGithubCheck() {
  if (!ghRepo.value) {
    await loadGithubCfg();
    if (!ghRepo.value) {
      ElMessage.warning('请先填写仓库地址');
      return;
    }
  }
  ghChecking.value = true;
  try {
    const res = await ghPost('/admin/update/github_check', {
      repo_url: ghRepo.value,
      token: ghToken.value,
    });
    ghResult.value = res.data || null;
    ElMessage[res.data?.has_new ? 'warning' : 'success'](res.msg || '检查完成');
  } finally {
    ghChecking.value = false;
  }
}

async function doGithubDownload() {
  if (!ghRepo.value) {
    await loadGithubCfg();
    if (!ghRepo.value) {
      ElMessage.warning('请先填写仓库地址');
      return;
    }
  }
  ghDownloading.value = true;
  try {
    const res = await ghPost('/admin/update/github_download', {
      repo_url: ghRepo.value,
      token: ghToken.value,
      force: 1,
    });
    validateResult.value = res.data || null;
    pending.value = res.data?.pending || '';
    ghResult.value = { has_new: true, tag: res.data?.version || '', current: info.value.commit || '' };
    ElMessage.success(res.msg || '校验通过');
  } finally {
    ghDownloading.value = false;
  }
}

async function doGithubCfgRemove() {
  try {
    await ElMessageBox.confirm('移除后 GitHub 在线更新将不可用（本地包上传不受影响）。确认移除？', '移除 GitHub 配置', { type: 'warning' });
  } catch {
    return;
  }
  const res = await ghPost('/admin/update/github_cfg_remove', {});
  ghCfg.value = { repo_url: '', token_set: false };
  ghRepo.value = '';
  ElMessage.success(res.msg || '已移除');
}

onMounted(() => {
  loadInfo();
  loadBackups();
  loadGithubCfg();
});
</script>

<style scoped>
.info-card { margin-bottom: 12px; }
.pending-line { margin-top: 10px; }
.gh-form { max-width: 640px; }
.gh-hint { color: var(--el-text-color-secondary); font-size: 12px; line-height: 1.6; }
.gh-result { margin-top: 12px; }
</style>
