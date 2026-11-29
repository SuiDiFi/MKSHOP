-- ===========================================================================
-- MKSHOP A2 商品运营接口权限点（幂等）
-- 新增：复制商品、批量回收、批量还原。角色授权需在后台角色管理中按需勾选。
-- ===========================================================================
SET NAMES utf8mb4;

INSERT INTO `mks_admin_router` (`parentId`,`title`,`sort`,`name`,`auth_type`,`api_url`,`methods`,`delete_time`)
SELECT COALESCE((SELECT c.`id` FROM `mks_admin_router` c
                 JOIN `mks_admin_router` p ON p.`id` = c.`parentId`
                 WHERE c.`path` = 'list' AND c.`auth_type` = 1 AND c.`delete_time` = 0
                   AND p.`path` = '/goods' AND p.`delete_time` = 0 LIMIT 1), 0),
       '复制商品', 110, 'goods_copy', 2, 'goods/copy', 'POST', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM (SELECT 1 FROM `mks_admin_router`
                                 WHERE `api_url` = 'goods/copy' AND `delete_time` = 0 LIMIT 1) x);

INSERT INTO `mks_admin_router` (`parentId`,`title`,`sort`,`name`,`auth_type`,`api_url`,`methods`,`delete_time`)
SELECT COALESCE((SELECT c.`id` FROM `mks_admin_router` c
                 JOIN `mks_admin_router` p ON p.`id` = c.`parentId`
                 WHERE c.`path` = 'list' AND c.`auth_type` = 1 AND c.`delete_time` = 0
                   AND p.`path` = '/goods' AND p.`delete_time` = 0 LIMIT 1), 0),
       '批量回收商品', 111, 'goods_batch_recycle', 2, 'goods/batch_recycle', 'POST', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM (SELECT 1 FROM `mks_admin_router`
                                 WHERE `api_url` = 'goods/batch_recycle' AND `delete_time` = 0 LIMIT 1) x);

INSERT INTO `mks_admin_router` (`parentId`,`title`,`sort`,`name`,`auth_type`,`api_url`,`methods`,`delete_time`)
SELECT COALESCE((SELECT c.`id` FROM `mks_admin_router` c
                 JOIN `mks_admin_router` p ON p.`id` = c.`parentId`
                 WHERE c.`path` = 'list' AND c.`auth_type` = 1 AND c.`delete_time` = 0
                   AND p.`path` = '/goods' AND p.`delete_time` = 0 LIMIT 1), 0),
       '批量还原商品', 112, 'goods_batch_restore', 2, 'goods/batch_restore', 'POST', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM (SELECT 1 FROM `mks_admin_router`
                                 WHERE `api_url` = 'goods/batch_restore' AND `delete_time` = 0 LIMIT 1) x);
