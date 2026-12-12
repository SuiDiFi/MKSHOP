<?php
// +----------------------------------------------------------------------
// | 卡密批量入库服务（从 CardController.insertCards 下沉，红线：分块事务 + 卡库数量回算）
// +----------------------------------------------------------------------
declare (strict_types = 1);

namespace app\common\service;

use app\common\model\Card;
use app\common\model\CardCate;
use think\facade\Db;

class CardService
{
    /**
     * 批量入库（分块事务）+ 卡库冗余数量回算
     * @return int 实际入库条数；失败返回 0
     */
    public static function insertCards(array $rows, int $cateId): int
    {
        Db::startTrans();
        try {
            foreach (array_chunk($rows, 500) as $chunk) {
                Card::insertAll($chunk);
            }
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            return 0;
        }
        self::refreshCateNum($cateId);
        return count($rows);
    }

    /**
     * 卡库冗余数量回算（待售数）
     */
    public static function refreshCateNum(int $cateId): void
    {
        if ($cateId <= 0) {
            return;
        }
        CardCate::where('id', $cateId)->update([
            'card_num'   => Card::where('card_cate_id', $cateId)->where('status', 1)->count(),
            'update_time' => time(),
        ]);
    }
}
