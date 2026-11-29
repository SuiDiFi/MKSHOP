-- ===========================================================================
-- MKSHOP A3 订单日志分页接口权限点（幂等）
-- ===========================================================================
SET NAMES utf8mb4;

INSERT INTO `mks_admin_router` (`parentId`,`title`,`sort`,`name`,`auth_type`,`api_url`,`methods`,`delete_time`)
SELECT COALESCE((SELECT c.`id` FROM `mks_admin_router` c
                 JOIN `mks_admin_router` p ON p.`id` = c.`parentId`
                 WHERE c.`path` = 'list' AND c.`auth_type` = 1 AND c.`delete_time` = 0
                   AND p.`path` = '/order' AND p.`delete_time` = 0 LIMIT 1), 0),
       '订单日志', 120, 'order_logs', 2, 'order/logs', 'GET', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM (SELECT 1 FROM `mks_admin_router`
                                 WHERE `api_url` = 'order/logs' AND `delete_time` = 0 LIMIT 1) x);
