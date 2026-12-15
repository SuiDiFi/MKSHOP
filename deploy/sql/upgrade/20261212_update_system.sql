-- ===========================================================================
-- MKSHOP 系统更新（「系统更新」页）权限点（幂等）
-- 菜单：设置 → 系统维护 → 系统更新（parentId=403，与定时任务同级）
-- 接口：update/info、update/validate、update/apply、update/backups
--       update/github_check、update/github_download、update/github_cfg、update/github_cfg_remove
-- 角色授权需在后台角色管理中按需勾选（超级管理员默认全量）。
-- ===========================================================================
SET NAMES utf8mb4;

-- 菜单节点：系统更新（auth_type=1，挂在系统维护 403 下）
INSERT INTO `mks_admin_router` (`parentId`,`title`,`sort`,`name`,`path`,`icon`,`component`,`redirect`,`hidden`,`levelHidden`,`tabHidden`,`badge`,`noColumn`,`noClosable`,`target`,`activeMenu`,`dot`,`dynamicNewTab`,`breadcrumbHidden`,`noKeepAlive`,`isCustomSvg`,`mode`,`auth_type`,`api_url`,`methods`,`delete_time`)
SELECT 403, '系统更新', 105, 'SystemUpdate', 'system_update', 'download-cloud-line', '@/views/setting/update', '', 0, 0, 0, '', 0, 0, '', '', 0, 0, 0, 0, 0, 'allOf', 1, '', '', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM (SELECT 1 FROM `mks_admin_router` WHERE `name` = 'SystemUpdate' AND `delete_time` = 0 LIMIT 1) x);

-- 接口权限点（auth_type=2）：父节点取「系统更新」菜单行
INSERT INTO `mks_admin_router` (`parentId`,`title`,`sort`,`name`,`auth_type`,`api_url`,`methods`,`delete_time`)
SELECT COALESCE((SELECT r.`id` FROM `mks_admin_router` r WHERE r.`name` = 'SystemUpdate' AND r.`auth_type` = 1 AND r.`delete_time` = 0 LIMIT 1), 0),
       '当前版本信息', 100, 'update_info', 2, 'update/info', 'GET', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM (SELECT 1 FROM `mks_admin_router` WHERE `api_url` = 'update/info' AND `delete_time` = 0 LIMIT 1) x);

INSERT INTO `mks_admin_router` (`parentId`,`title`,`sort`,`name`,`auth_type`,`api_url`,`methods`,`delete_time`)
SELECT COALESCE((SELECT r.`id` FROM `mks_admin_router` r WHERE r.`name` = 'SystemUpdate' AND r.`auth_type` = 1 AND r.`delete_time` = 0 LIMIT 1), 0),
       '校验更新包', 101, 'update_validate', 2, 'update/validate', 'POST', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM (SELECT 1 FROM `mks_admin_router` WHERE `api_url` = 'update/validate' AND `delete_time` = 0 LIMIT 1) x);

INSERT INTO `mks_admin_router` (`parentId`,`title`,`sort`,`name`,`auth_type`,`api_url`,`methods`,`delete_time`)
SELECT COALESCE((SELECT r.`id` FROM `mks_admin_router` r WHERE r.`name` = 'SystemUpdate' AND r.`auth_type` = 1 AND r.`delete_time` = 0 LIMIT 1), 0),
       '执行系统更新', 102, 'update_apply', 2, 'update/apply', 'POST', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM (SELECT 1 FROM `mks_admin_router` WHERE `api_url` = 'update/apply' AND `delete_time` = 0 LIMIT 1) x);

INSERT INTO `mks_admin_router` (`parentId`,`title`,`sort`,`name`,`auth_type`,`api_url`,`methods`,`delete_time`)
SELECT COALESCE((SELECT r.`id` FROM `mks_admin_router` r WHERE r.`name` = 'SystemUpdate' AND r.`auth_type` = 1 AND r.`delete_time` = 0 LIMIT 1), 0),
       '更新备份列表', 103, 'update_backups', 2, 'update/backups', 'GET', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM (SELECT 1 FROM `mks_admin_router` WHERE `api_url` = 'update/backups' AND `delete_time` = 0 LIMIT 1) x);

-- GitHub 在线更新接口权限点（auth_type=2）
INSERT INTO `mks_admin_router` (`parentId`,`title`,`sort`,`name`,`auth_type`,`api_url`,`methods`,`delete_time`)
SELECT COALESCE((SELECT r.`id` FROM `mks_admin_router` r WHERE r.`name` = 'SystemUpdate' AND r.`auth_type` = 1 AND r.`delete_time` = 0 LIMIT 1), 0),
       'GitHub检查新版本', 104, 'update_github_check', 2, 'update/github_check', 'POST', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM (SELECT 1 FROM `mks_admin_router` WHERE `api_url` = 'update/github_check' AND `delete_time` = 0 LIMIT 1) x);

INSERT INTO `mks_admin_router` (`parentId`,`title`,`sort`,`name`,`auth_type`,`api_url`,`methods`,`delete_time`)
SELECT COALESCE((SELECT r.`id` FROM `mks_admin_router` r WHERE r.`name` = 'SystemUpdate' AND r.`auth_type` = 1 AND r.`delete_time` = 0 LIMIT 1), 0),
       'GitHub下载更新', 105, 'update_github_download', 2, 'update/github_download', 'POST', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM (SELECT 1 FROM `mks_admin_router` WHERE `api_url` = 'update/github_download' AND `delete_time` = 0 LIMIT 1) x);

INSERT INTO `mks_admin_router` (`parentId`,`title`,`sort`,`name`,`auth_type`,`api_url`,`methods`,`delete_time`)
SELECT COALESCE((SELECT r.`id` FROM `mks_admin_router` r WHERE r.`name` = 'SystemUpdate' AND r.`auth_type` = 1 AND r.`delete_time` = 0 LIMIT 1), 0),
       'GitHub配置管理', 106, 'update_github_cfg', 2, 'update/github_cfg', 'GET,POST', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM (SELECT 1 FROM `mks_admin_router` WHERE `api_url` = 'update/github_cfg' AND `delete_time` = 0 LIMIT 1) x);

INSERT INTO `mks_admin_router` (`parentId`,`title`,`sort`,`name`,`auth_type`,`api_url`,`methods`,`delete_time`)
SELECT COALESCE((SELECT r.`id` FROM `mks_admin_router` r WHERE r.`name` = 'SystemUpdate' AND r.`auth_type` = 1 AND r.`delete_time` = 0 LIMIT 1), 0),
       'GitHub配置移除', 107, 'update_github_cfg_remove', 2, 'update/github_cfg_remove', 'POST', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM (SELECT 1 FROM `mks_admin_router` WHERE `api_url` = 'update/github_cfg_remove' AND `delete_time` = 0 LIMIT 1) x);
