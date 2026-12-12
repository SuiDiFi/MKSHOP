<?php
// +----------------------------------------------------------------------
// | 后台 · 财务对账管理（M7 对齐 KASUSHOU moneyday / 渠道对账 dockingday）
// +----------------------------------------------------------------------
declare (strict_types = 1);

namespace app\controller\admin;

use app\common\service\MoneyDayService;
use app\common\model\MemberMoney;


class MoneyDayController extends Base
{
    /**
     * 客户对账列表
     * GET date? uid?
     */
    public function index()
    {
        $result = MoneyDayListService::moneyDayList((string) $this->request->param('date', ''), (int) $this->request->param('uid', 0));
        return $this->ok($result);
    }

    /**
     * 手动更新指定日期对账单（对齐「更新对账单」按钮）
     */
    public function update()
    {
        $date = (string) $this->request->param('date', date('Y-m-d', strtotime('-1 day')));
        $count = MoneyDayService::generate($date);
        return $this->ok(['count' => $count], "已生成 {$date} 对账单 {$count} 条");
    }

    /**
     * 渠道对账列表
     */
    public function channel_index()
    {
        $result = MoneyDayListService::dockingDayList((string) $this->request->param('date', ''));
        return $this->ok($result);
    }

    /**
     * 手动更新渠道对账
     */
    public function channel_update()
    {
        $date = (string) $this->request->param('date', date('Y-m-d', strtotime('-1 day')));
        $count = MoneyDayService::generateChannel($date);
        return $this->ok(['count' => $count], "已生成 {$date} 渠道对账单 {$count} 条");
    }

    /**
     * 客户对账导出 CSV
     */
    public function export()
    {
        $rows = MoneyDayListService::moneyDayExport((string) $this->request->param('date', ''));
        $header = ['日期', '用户ID', '期初余额', '期末余额', '加款金额', '扣款金额', '充值金额', '订单利润',
            '订单金额', '订单成本', '退款金额', '订单佣金', '充值手续费'];
        return response_csv('moneyday_' . date('Ymd_His') . '.csv', $header, array_map(function ($r) {
            return [
                $r['total_create_time'], $r['uid'], $r['money_before_balance'], $r['money_after_balance'],
                $r['money_add_money'], $r['money_sub_money'], $r['recharge_money'], $r['order_order_price'],
                $r['order_total_price'], $r['order_cost_value'], $r['order_back_price'],
                $r['order_commission_money'], $r['recharge_money_service'],
            ];
        }, $rows));
    }
}
