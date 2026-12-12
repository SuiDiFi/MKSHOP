<?php
// +----------------------------------------------------------------------
// | 卡密库存查询服务（从 front GoodsController 下沉：读卡库余量统一的入口）
// +----------------------------------------------------------------------
declare (strict_types = 1);

namespace app\common\service;

use app\common\model\CardCate;

class CardStockService
{
    /**
     * 卡密类目余量（card_num）
     */
    public static function cardCateNum(int $cateId): int
    {
        $cate = CardCate::findOrEmpty($cateId);
        return $cate->isEmpty() ? 0 : (int) $cate->getAttr('card_num');
    }
}
