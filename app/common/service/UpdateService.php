<?php
// +----------------------------------------------------------------------
// | 系统更新服务（后台「系统更新」页后端：校验包 → 备份 → 解包覆盖 → 执行迁移 → 回写 build-info）
// | 红线：更新包只含清单内文件（白名单校验）；备份为目录级快照；迁移复用 Upgrade 命令的记录表
// +----------------------------------------------------------------------
declare (strict_types = 1);

namespace app\common\service;

use think\facade\Db;
use think\exception\Throwable;

class UpdateService
{
    /** 更新包允许覆盖的路径前缀（白名单：后端 + 构建产物；不含 .env / 数据库 / runtime） */
    private const ALLOWED_PREFIXES = [
        'app/',
        'config/',
        'route/',
        'mks/',
        'public/',
        'deploy/sql/upgrade/',
        'composer.json',
        'composer.lock',
        'build-info.json',
        '.gitattributes',
        '.gitignore',
        'think',
        'tests/',
    ];

    /** 单包大小上限 60MB（50M 上传限制留余量） */
    private const MAX_PACK_SIZE = 60 * 1024 * 1024;

    /** 备份目录根（runtime 下，runtime 不随包覆盖） */
    private const BACKUP_ROOT = 'runtime/backup';

    /**
     * 发布包内清单文件名（更新包根目录下的清单，逐文件校验存在性）
     */
    private const MANIFEST_NAME = 'manifest.txt';

    /**
     * 校验更新包：zip 魔数 + 大小 + 清单内每个文件都在包内且路径在白名单
     * 返回 ['ok'=>bool, 'msg'=>string, 'files'=>int, 'version'=>string|null]
     */
    public static function validatePackage(string $zipPath): array
    {
        if (!is_file($zipPath)) {
            return ['ok' => false, 'msg' => '更新包文件不存在', 'files' => 0, 'version' => null];
        }
        $size = filesize($zipPath);
        if ($size < 4 || $size > self::MAX_PACK_SIZE) {
            return ['ok' => false, 'msg' => '更新包大小异常（应为 4B~60MB）', 'files' => 0, 'version' => null];
        }
        $fh = fopen($zipPath, 'rb');
        $magic = fread($fh, 4);
        fclose($fh);
        if ($magic !== "PK\x03\x04") {
            return ['ok' => false, 'msg' => '更新包不是合法 zip 文件', 'files' => 0, 'version' => null];
        }

        $zip = new \ZipArchive();
        if ($zip->open($zipPath) !== true) {
            return ['ok' => false, 'msg' => '更新包无法打开', 'files' => 0, 'version' => null];
        }
        $manifest = $zip->getFromName(self::MANIFEST_NAME);
        if ($manifest === false || $manifest === '') {
            $zip->close();
            return ['ok' => false, 'msg' => '更新包缺少清单文件（manifest.txt）', 'files' => 0, 'version' => null];
        }
        $entries = [];
        foreach (explode("\n", $manifest) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            $parts = explode("\t", $line, 2);
            $path = $parts[0];
            if (!self::isAllowed($path)) {
                $zip->close();
                return ['ok' => false, 'msg' => "更新包含禁止路径：{$path}", 'files' => 0, 'version' => null];
            }
            $entries[] = $path;
        }
        if ($entries === []) {
            $zip->close();
            return ['ok' => false, 'msg' => '更新包清单为空', 'files' => 0, 'version' => null];
        }
        $missing = [];
        foreach ($entries as $path) {
            if ($zip->statIndex($zip->locateName($path)) === false) {
                $missing[] = $path;
            }
        }
        if ($missing !== []) {
            $zip->close();
            return ['ok' => false, 'msg' => '更新包缺文件：' . implode(',', array_slice($missing, 0, 3)), 'files' => count($entries), 'version' => null];
        }
        $zip->close();
        return ['ok' => true, 'msg' => '校验通过', 'files' => count($entries), 'version' => self::manifestVersion($manifest)];
    }

    /**
     * 执行更新：备份 → 覆盖文件 → 执行迁移 SQL → 回写 build-info
     * 返回 ['ok'=>bool, 'msg'=>string, 'backup'=>string|null, 'applied'=>int]
     * 失败时已自动回滚（恢复备份）。
     */
    public static function apply(string $zipPath, string $rootDir): array
    {
        $v = self::validatePackage($zipPath);
        if (!$v['ok']) {
            return ['ok' => false, 'msg' => $v['msg'], 'backup' => null, 'applied' => 0];
        }

        $root = rtrim($rootDir, '/');
        $stamp = date('Ymd_His');
        $backupDir = "{$root}/" . self::BACKUP_ROOT . "/{$stamp}";
        $tmpDir = "{$root}/runtime/update_tmp_{$stamp}";

        Db::startTrans();
        try {
            // 1. 备份（目录级快照：只备份清单内文件，保持与原结构一致）
            @mkdir($backupDir, 0775, true);
            $zip = new \ZipArchive();
            $zip->open($zipPath);
            $manifest = $zip->getFromName(self::MANIFEST_NAME);
            $entries = [];
            foreach (explode("\n", $manifest) as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }
                $parts = explode("\t", $line, 2);
                $path = $parts[0];
                $entries[] = $path;
                $dest = "{$root}/{$path}";
                if (is_file($dest)) {
                    $relBackup = self::BACKUP_ROOT . "/{$stamp}/{$path}";
                    @mkdir(dirname("{$root}/{$relBackup}"), 0775, true);
                    copy($dest, "{$root}/{$relBackup}");
                }
            }

            // 2. 解包覆盖（先清空目标目录内同路径，再写新文件）
            @mkdir($tmpDir, 0775, true);
            foreach ($entries as $path) {
                $content = $zip->getFromName($path);
                if ($content === false) {
                    throw new \RuntimeException("包内文件缺失：{$path}");
                }
                $dest = "{$root}/{$path}";
                @mkdir(dirname($dest), 0775, true);
                file_put_contents($dest, $content);
            }
            $zip->close();

            // 3. 执行迁移 SQL（沿用 deploy/sql/upgrade/ 日期命名 + mks_schema_version 记录）
            $applied = self::runMigrations($root);

            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            self::restore($stamp, $entries, $root);
            return ['ok' => false, 'msg' => '更新失败已回滚：' . $e->getMessage(), 'backup' => $backupDir, 'applied' => 0];
        }

        // 4. 回写 build-info.json（commit/built_at/db_migration_version）
        $info = [
            'schema' => 1,
            'commit' => $v['version'] ?? '',
            'built_at' => time(),
            'db_migration_version' => self::latestDbMigration($root),
        ];
        file_put_contents("{$root}/build-info.json", json_encode($info, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n");

        return ['ok' => true, 'msg' => "更新完成（应用 {$applied} 个迁移）", 'backup' => $backupDir, 'applied' => $applied];
    }

    /**
     * 执行 deploy/sql/upgrade/*.sql（未记录的按文件名顺序执行并记录 success）
     * fail 状态的脚本不自动重跑（已知坑：更新器提示管理员手动处理）
     */
    private static function runMigrations(string $root): int
    {
        $dir = "{$root}/deploy/sql/upgrade";
        $files = glob("{$dir}/*.sql");
        sort($files);
        $applied = 0;
        foreach ($files as $file) {
            $version = basename($file);
            $status = Db::name('schema_version')->where('version', $version)->value('status');
            if ($status === 'success') {
                continue;
            }
            if ($status === 'fail') {
                continue; // 已知坑：不自动重跑 fail 脚本，提示管理员
            }
            $sql = file_get_contents($file);
            Db::execute($sql);
            Db::name('schema_version')->insert([
                'version' => $version,
                'status' => 'success',
                'executed_time' => time(),
            ]);
            $applied++;
        }
        return $applied;
    }

    /**
     * 最新已成功的迁移版本（build-info 回写用）
     */
    public static function latestDbMigration(string $root): string
    {
        $dir = "{$root}/deploy/sql/upgrade";
        $files = glob("{$dir}/*.sql");
        rsort($files);
        foreach ($files as $file) {
            $version = basename($file);
            $status = Db::name('schema_version')->where('version', $version)->value('status');
            if ($status === 'success') {
                return $version;
            }
        }
        return '';
    }

    /**
     * 失败回滚：按清单恢复备份文件（备份结构 runtime/backup/{stamp}/{path}）
     */
    private static function restore(string $stamp, array $entries, string $root): void
    {
        foreach ($entries as $path) {
            $src = "{$root}/" . self::BACKUP_ROOT . "/{$stamp}/{$path}";
            $dest = "{$root}/{$path}";
            if (is_file($src)) {
                @mkdir(dirname($dest), 0775, true);
                copy($src, $dest);
            }
        }
        @rmdir("{$root}/" . self::BACKUP_ROOT . "/{$stamp}");
    }

    /**
     * 路径白名单校验
     */
    private static function isAllowed(string $path): bool
    {
        if (str_contains($path, '..') || str_starts_with($path, '/') || str_starts_with($path, '\\')) {
            return false;
        }
        foreach (self::ALLOWED_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }
        return false;
    }

    /**
     * 从清单头注释解析版本（# version=vX.Y.Z）
     */
    private static function manifestVersion(string $manifest): ?string
    {
        foreach (explode("\n", $manifest) as $line) {
            if (preg_match('/^#\s*version=(.+)$/', trim($line), $m)) {
                return trim($m[1]);
            }
        }
        return null;
    }
}
