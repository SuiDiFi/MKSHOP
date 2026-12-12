<?php
// +----------------------------------------------------------------------
// | 商品名批量解析（PriceReadyController 列表补充下沉）
// +----------------------------------------------------------------------
declare (strict_types = 1);

namespace app\common\service;

use app\common\model\Goods;
use think\facade\Db;

class GoodsNameService
{
    /**
     * 按 id 批量取商品名：['id' => 'goods_name']
     */
    public static function namesByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        return Db::name('goods')->whereIn('id', $ids)->column('goods_name', 'id');
    }
}
