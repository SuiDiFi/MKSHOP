<?php
// +----------------------------------------------------------------------
// | 用户权限模板绑定服务（从 UserPriceTplController 下沉：事务边界收口在 service）
// +----------------------------------------------------------------------
declare (strict_types = 1);

namespace app\common\service;

use app\common\model\UserPriceTpl;
use think\facade\Db;

class UserPriceTplService
{
    /**
     * 全量替换绑定（null=不改动该端绑定）
     */
    public static function syncBindings(int $tplId, ?array $users, ?array $goods): void
    {
        Db::startTrans();
        try {
            if ($users !== null) {
                Db::name('user_price_tpl_user')->where('tpl_id', $tplId)->delete();
                if ($users !== []) {
                    Db::name('user_price_tpl_user')->insertAll(
                        array_map(fn ($uid) => ['tpl_id' => $tplId, 'uid' => $uid], $users)
                    );
                }
            }
            if ($goods !== null) {
                Db::name('user_price_tpl_goods')->where('tpl_id', $tplId)->delete();
                if ($goods !== []) {
                    Db::name('user_price_tpl_goods')->insertAll(
                        array_map(fn ($gid) => ['tpl_id' => $tplId, 'goods_id' => $gid], $goods)
                    );
                }
            }
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 软删模板并清理两端绑定
     */
    public static function deleteTpl(int $id): void
    {
        Db::startTrans();
        try {
            $row = UserPriceTpl::findOrEmpty($id);
            if (!$row->isEmpty()) {
                $row->delete();
            }
            Db::name('user_price_tpl_user')->where('tpl_id', $id)->delete();
            Db::name('user_price_tpl_goods')->where('tpl_id', $id)->delete();
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 列表补充：各模板已绑定用户数/商品数 [user=>[tpl_id=>n], goods=>[tpl_id=>n]]
     */
    public static function bindingCounts(array $tplIds): array
    {
        $userCount  = Db::name('user_price_tpl_user')->whereIn('tpl_id', $tplIds)->group('tpl_id')->column('COUNT(*)', 'tpl_id');
        $goodsCount = Db::name('user_price_tpl_goods')->whereIn('tpl_id', $tplIds)->group('tpl_id')->column('COUNT(*)', 'tpl_id');
        return ['user' => $userCount, 'goods' => $goodsCount];
    }

    /**
     * 详情回显：已绑定用户/商品 id 列表
     */
    public static function bindingIds(int $tplId): array
    {
        return [
            'user'  => Db::name('user_price_tpl_user')->where('tpl_id', $tplId)->column('uid'),
            'goods' => Db::name('user_price_tpl_goods')->where('tpl_id', $tplId)->column('goods_id'),
        ];
    }
}

    /**
     * 列表补充：各模板已绑定用户数/商品数 [user=>[tpl_id=>n], goods=>[tpl_id=>n]]
     */
    public static function bindingCounts(array $tplIds): array
    {
        $userCount  = Db::name('user_price_tpl_user')->whereIn('tpl_id', $tplIds)->group('tpl_id')->column('COUNT(*)', 'tpl_id');
        $goodsCount = Db::name('user_price_tpl_goods')->whereIn('tpl_id', $tplIds)->group('tpl_id')->column('COUNT(*)', 'tpl_id');
        return ['user' => $userCount, 'goods' => $goodsCount];
    }

    /**
     * 详情回显：已绑定用户/商品 id 列表
     */
    public static function bindingIds(int $tplId): array
    {
        return [
            'user'  => Db::name('user_price_tpl_user')->where('tpl_id', $tplId)->column('uid'),
            'goods' => Db::name('user_price_tpl_goods')->where('tpl_id', $tplId)->column('goods_id'),
        ];
    }
