<?php
// +----------------------------------------------------------------------
// | 后台 · 系统更新（「系统更新」页：本地包上传 + GitHub 在线更新）
// +----------------------------------------------------------------------
declare (strict_types = 1);

namespace app\controller\admin;

use app\common\service\UpdateService;

class UpdateController extends Base
{
    /**
     * 当前版本（读 build-info.json + 数据库迁移版本）
     * GET /admin/update/info
     */
    public function info()
    {
        $root = dirname(__DIR__, 3);
        $info = ['commit' => '', 'version' => '', 'built_at' => 0, 'db_migration_version' => ''];
        $file = "{$root}/build-info.json";
        if (is_file($file)) {
            $data = json_decode((string) file_get_contents($file), true);
            if (is_array($data)) {
                $info['commit'] = (string) ($data['commit'] ?? '');
                $info['version'] = (string) ($data['version'] ?? '');
                $info['built_at'] = (int) ($data['built_at'] ?? 0);
                $info['db_migration_version'] = (string) ($data['db_migration_version'] ?? '');
            }
        }
        $info['db_migration_version'] = (string) UpdateService::latestDbMigration($root);
        return $this->ok($info);
    }

    /**
     * 校验更新包（上传后先校验，展示清单与版本）
     * POST multipart: file
     */
    public function validate()
    {
        $root = dirname(__DIR__, 3);
        $file = $this->request->file('file');
        if ($file === null) {
            return $this->fail('请选择更新包');
        }
        $tmp = $file->getPathname();
        $res = UpdateService::validatePackage($tmp);
        if (!$res['ok']) {
            return $this->fail($res['msg']);
        }
        // 暂存待确认（文件名带时间戳，避免并发覆盖）
        $keep = $root . "/runtime/" . basename($file->getPathname());
        @mkdir(dirname($keep), 0775, true);
        rename($tmp, $keep);
        return $this->ok([
            'version' => $res['version'],
            'files' => $res['files'],
            'pending' => basename($keep),
        ], '校验通过');
    }

    /**
     * 执行更新（确认更新 → 应用暂存包）
     * POST {pending: 文件名}
     */
    public function apply()
    {
        $pending = (string) $this->request->param('pending', '');
        if ($pending === '' || !str_ends_with($pending, '.zip')) {
            return $this->fail('请先校验更新包');
        }
        $root = dirname(__DIR__, 3);
        $res = UpdateService::apply($root . '/runtime/' . $pending, $root);
        if (!$res['ok']) {
            return $this->fail($res['msg']);
        }
        return $this->ok([
            'applied' => $res['applied'],
            'backup' => $res['backup'],
        ], $res['msg']);
    }

    /**
     * GitHub：检查最新版本（配置仓库地址 + Token 后对比）
     * POST {repo_url: ..., token: ...}（token 可留空沿用已保存配置）
     */
    public function githubCheck()
    {
        $root = dirname(__DIR__, 3);
        $body = (array) $this->request->post();
        $res = UpdateService::githubCheck($root, $body);
        if (!$res['ok']) {
            return $this->fail($res['msg']);
        }
        return $this->ok([
            'has_new' => $res['has_new'],
            'tag' => $res['tag'],
            'current' => $res['current'],
        ], $res['msg']);
    }

    /**
     * GitHub：下载最新版本 → 按白名单重建受控包 → 校验 → 暂存待确认
     * POST {repo_url: ..., token: ..., force: 1?}
     */
    public function githubDownload()
    {
        $root = dirname(__DIR__, 3);
        $body = (array) $this->request->post();
        $res = UpdateService::githubDownload($root, $body);
        if (!$res['ok']) {
            return $this->fail($res['msg']);
        }
        return $this->ok([
            'version' => $res['version'],
            'files' => $res['files'],
            'pending' => $res['pending'],
        ], $res['msg']);
    }

    /**
     * GitHub 更新配置：查看
     * GET /admin/update/github_cfg
     */
    public function githubCfg()
    {
        $root = dirname(__DIR__, 3);
        $cfg = UpdateService::githubCfg($root);
        return $this->ok([
            'repo_url' => $cfg['repo_url'],
            'token_set' => $cfg['token'] !== '',
        ]);
    }

    /**
     * GitHub 更新配置：保存
     * POST {repo_url: ..., token: ...}
     */
    public function githubCfgSave()
    {
        $root = dirname(__DIR__, 3);
        $body = (array) $this->request->post();
        $repoUrl = trim((string) ($body['repo_url'] ?? ''));
        $token = (string) ($body['token'] ?? '');
        if ($repoUrl === '') {
            return $this->fail('请填写仓库地址');
        }
        UpdateService::saveGithubCfg($root, ['repo_url' => $repoUrl, 'token' => $token]);
        return $this->ok(null, '配置已保存');
    }

    /**
     * GitHub 更新配置：移除
     * POST {}
     */
    public function githubCfgRemove()
    {
        $root = dirname(__DIR__, 3);
        UpdateService::removeGithubCfg($root);
        return $this->ok(null, '已移除 GitHub 更新配置');
    }

    /**
     * 备份列表（runtime/backup/ 下的快照）
     * GET /admin/update/backups
     */
    public function backups()
    {
        $root = dirname(__DIR__, 3);
        $dir = $root . "/runtime/backup";
        $list = [];
        if (is_dir($dir)) {
            foreach (scandir($dir) as $d) {
                if ($d === '.' || $d === '..' || !is_dir($dir . '/' . $d)) {
                    continue;
                }
                $list[] = ['name' => $d, 'time' => (int) filemtime($dir . '/' . $d)];
            }
        }
        usort($list, fn ($a, $b) => $b['time'] <=> $a['time']);
        return $this->ok(['list' => array_slice($list, 0, 20)]);
    }
}
