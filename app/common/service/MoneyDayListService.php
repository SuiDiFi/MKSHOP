<?php
// +----------------------------------------------------------------------
// | 财务对账列表查询服务（从 MoneyDayController 下沉：只读查询统一走 service）
// +----------------------------------------------------------------------
declare (strict_types = 1);

namespace app\common\service;

use think\facade\Db;

class MoneyDayListService
{
    /**
     * 客户对账列表（GET date? uid?）
     */
    public static function moneyDayList(?string $date, int $uid, int $limit = 200): array
    {
        $query = Db::name('money_day')->order('total_create_time desc, uid asc');
        if ($date !== '') {
            $query = $query->where('total_create_time', $date);
        }
        if ($uid > 0) {
            $query = $query->where('uid', $uid);
        }
        $list = $query->limit($limit)->select()->toArray();
        return ['list' => $list, 'count' => count($list)];
    }

    /**
     * 渠道对账列表（GET date?）
     */
    public static function dockingDayList(?string $date, int $limit = 200): array
    {
        $query = Db::name('docking_day')->order('day desc, supplier_id asc');
        if ($date !== '') {
            $query = $query->where('day', $date);
        }
        $list = $query->limit($limit)->select()->toArray();
        return ['list' => $list, 'count' => count($list)];
    }

    /**
     * 客户对账导出（CSV 行，最多 5000）
     */
    public static function moneyDayExport(?string $date, int $limit = 5000): array
    {
        $query = Db::name('money_day')->order('total_create_time desc, uid asc');
        if ($date !== '') {
            $query = $query->where('total_create_time', $date);
        }
        return $query->limit($limit)->select()->toArray();
    }
}
