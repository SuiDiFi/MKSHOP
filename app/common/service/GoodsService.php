<?php
// +----------------------------------------------------------------------
// | 商品批量操作服务（批量上下架 + 批量排序，从 GoodsController 下沉）
// +----------------------------------------------------------------------
declare (strict_types = 1);

namespace app\common\service;

use app\common\model\Goods;
use think\facade\Db;

class GoodsService
{
    /**
     * 批量上下架 / 批量删除（status 8=下架）
     * @return array{success:int,skipped:array}
     */
    public static function batchStatus(array $ids, int $target): array
    {
        $success = 0;
        $skipped = [];
        Db::startTrans();
        try {
            foreach ($ids as $id) {
                $query = Goods::where('id', $id);
                if ($target === 8) {
                    $query->where('status', '<>', 8);
                } else {
                    $query->where('status', 8);
                }
                $affected = $query->update(['status' => $target, 'status_time' => time()]);
                if ($affected > 0) {
                    $success++;
                } else {
                    $skipped[] = $id;
                }
            }
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
        return ['success' => $success, 'skipped' => $skipped];
    }

    /**
     * 批量排序
     */
    public static function batchSort(array $items): void
    {
        Db::startTrans();
        try {
            foreach ($items as $it) {
                $id   = (int) ($it['id'] ?? 0);
                $sort = (int) ($it['sort'] ?? 0);
                if ($id > 0) {
                    Goods::where('id', $id)->update(['sort' => $sort]);
                }
            }
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 分类商品数回算（分类编辑后冗余字段刷新，红线：FIND_IN_SET 参数绑定）
     */
    public static function refreshCategoryGoodsNum(int $categoryId): void
    {
        $num = self::goodsNumInCategory($categoryId);
        Db::name('goods')
            ->whereRaw('FIND_IN_SET(?, category_ids)', [$categoryId])
            ->where('delete_time', 0)
            ->update(['goods_num' => $num]);
    }

    /**
     * 分类下商品数（FIND_IN_SET 参数绑定）
     */
    public static function goodsNumInCategory(int $categoryId): int
    {
        return Db::name('goods')
            ->whereRaw('FIND_IN_SET(?, category_ids)', [$categoryId])
            ->where('delete_time', 0)
            ->count();
    }
}

    /**
     * 分类商品数回算（分类编辑后冗余字段刷新，红线：FIND_IN_SET 参数绑定）
     */
    public static function refreshCategoryGoodsNum(int $categoryId): void
    {
        $num = self::goodsNumInCategory($categoryId);
        Db::name('goods')
            ->whereRaw('FIND_IN_SET(?, category_ids)', [$categoryId])
            ->where('delete_time', 0)
            ->update(['goods_num' => $num]);
    }

    /**
     * 分类下商品数（FIND_IN_SET 参数绑定）
     */
    public static function goodsNumInCategory(int $categoryId): int
    {
        return Db::name('goods')
            ->whereRaw('FIND_IN_SET(?, category_ids)', [$categoryId])
            ->where('delete_time', 0)
            ->count();
    }
