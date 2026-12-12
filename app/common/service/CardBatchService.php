<?php
// +----------------------------------------------------------------------
// | 卡密批量操作服务（从 CardController 下沉：软删必须显式 UPDATE）
// +----------------------------------------------------------------------
declare (strict_types = 1);

namespace app\common\service;

use think\facade\Db;

class CardBatchService
{
    /**
     * 批量软删（红线：SoftDelete 的 delete() 在 defaultSoftDelete=0 下会写成 delete_time=0，
     * 批量软删必须显式 UPDATE delete_time）
     */
    public static function softDelete(array $ids): int
    {
        return Db::name('card')
            ->whereIn('id', $ids)
            ->where('delete_time', 0)
            ->update([
                'delete_time' => time(),
                'update_time' => time(),
            ]);
    }
}
