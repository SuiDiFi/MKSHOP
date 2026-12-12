<?php
// +----------------------------------------------------------------------
// | MKSHOP 后台路由（/admin/*）
// 鉴权链：Cors → [公开] / [AdminToken → AdminAuth → AdminLog]
// 红线：接口必须同时在 mks_admin_router 登记（auth_type=2）或加入 mks_api_permission 白名单，否则默认拒绝
// 注意：规则值的多级控制器用点号（admin.LoginController/login），斜杠会被解析为参数（与原系统 v1.index.Index 风格一致）；
//       控制器统一在 app/controller/admin/ 下，规则值首段固定为 admin
// +----------------------------------------------------------------------
use think\facade\Route;

Route::group('admin', function () {

    // ── 公开组（无需登录态）─────────────────────────────
    Route::group(function () {
        Route::post('login/login', 'admin.LoginController/login');       // 登录
    });

    // ── 鉴权组（需登录 + RBAC + 操作日志）─────────────────
    Route::group(function () {

        // 会话管理（白名单豁免 RBAC）
        Route::post('login/logout', 'admin.LoginController/logout');     // 登出
        Route::get('login/getInfo', 'admin.LoginController/getInfo');    // 我的信息
        Route::get('login/getMenus', 'admin.LoginController/getMenus');  // 菜单树

        // 管理员管理（权限点 admin/*）
        Route::get('admin/index', 'admin.AdminController/index');
        Route::get('admin/read/:id', 'admin.AdminController/read');
        Route::post('admin/create', 'admin.AdminController/create');
        Route::post('admin/save/:id', 'admin.AdminController/save');
        Route::post('admin/delete/:id', 'admin.AdminController/delete');
        Route::post('admin/modify/:id', 'admin.AdminController/modify');
        Route::get('admin/login_log', 'admin.AdminController/login_log');
        Route::get('admin/do_log', 'admin.AdminController/do_log');
        Route::post('admin/do_log_type', 'admin.AdminController/do_log_type');
        Route::get('admin/login_status', 'admin.AdminController/login_status');
        Route::post('admin/del_login_status', 'admin.AdminController/del_login_status');

        // 角色管理（权限点 role/*）
        Route::get('role/index', 'admin.RoleController/index');
        Route::get('role/read/:id', 'admin.RoleController/read');
        Route::post('role/list', 'admin.RoleController/list');
        Route::post('role/save/:id', 'admin.RoleController/save');
        Route::post('role/create', 'admin.RoleController/create');
        Route::post('role/delete/:id', 'admin.RoleController/delete');
        Route::post('role/modify_role/:id', 'admin.RoleController/modify_role');

        // 菜单/接口权限管理（权限点 router/*）
        Route::get('router/index', 'admin.RouterController/index');
        Route::get('router/read/:id', 'admin.RouterController/read');
        Route::post('router/list', 'admin.RouterController/list');
        Route::post('router/create', 'admin.RouterController/create');
        Route::post('router/save/:id', 'admin.RouterController/save');
        Route::post('router/delete/:id', 'admin.RouterController/delete');

        // 系统配置中心 + 字典（权限点 sys/*；字典管理为 MKSHOP 新增权限点）
        Route::get('sys/config_group_form', 'admin.SysController/config_group_form');
        Route::post('sys/save_config_group', 'admin.SysController/save_config_group');
        Route::get('sys/config_group_list', 'admin.SysController/config_group_list');
        Route::get('sys/dict_options', 'admin.SysController/dict_options');
        Route::get('sys/dict_index', 'admin.SysController/dict_index');
        Route::post('sys/dict_save', 'admin.SysController/dict_save');
        Route::post('sys/dict_delete', 'admin.SysController/dict_delete');

        // 文件（权限点 file/*）
        Route::get('file/index', 'admin.FileController/index');
        Route::post('file/upload', 'admin.FileController/upload');
        Route::post('file/delete', 'admin.FileController/delete');

        // 定时任务（权限点 sys_timer/*）
        Route::get('sys_timer/index', 'admin.SysTimerController/index');
        Route::get('sys_timer/read/:id', 'admin.SysTimerController/read');
        Route::post('sys_timer/task_name', 'admin.SysTimerController/task_name');
        Route::post('sys_timer/save/:id', 'admin.SysTimerController/save');
        Route::post('sys_timer/create', 'admin.SysTimerController/create');
        Route::post('sys_timer/delete/:id', 'admin.SysTimerController/delete');
        Route::post('sys_timer/modify/:id', 'admin.SysTimerController/modify');

        // ── M1 商品模块 ──────────────────────────────────────
        // 商品（权限点 goods/*）
        Route::get('goods/index', 'admin.GoodsController/index');
        Route::get('goods/read/:id', 'admin.GoodsController/read');
        Route::post('goods/list', 'admin.GoodsController/list');
        Route::post('goods/create', 'admin.GoodsController/create');
        Route::post('goods/save/:id', 'admin.GoodsController/save');
        Route::post('goods/delete/:id', 'admin.GoodsController/delete');
        Route::post('goods/destroy/:id', 'admin.GoodsController/destroy');
        Route::post('goods/restore/:id', 'admin.GoodsController/restore');
        Route::post('goods/copy/:id', 'admin.GoodsController/copy');
        Route::post('goods/batch_recycle', 'admin.GoodsController/batch_recycle');
        Route::post('goods/batch_restore', 'admin.GoodsController/batch_restore');
        Route::post('goods/modify/:id', 'admin.GoodsController/modify');
        Route::post('goods/sort', 'admin.GoodsController/sort');
        Route::post('goods/save_goods_stock', 'admin.GoodsController/save_goods_stock');
        Route::post('goods/status_type', 'admin.GoodsController/status_type');
        // 商品状态页签数量角标（M8 UI 对齐；权限点见 mks_m8c.sql）
        Route::get('goods/status_counts', 'admin.GoodsController/statusCounts');
        Route::get('goods/export', 'admin.GoodsController/export');              // M7 商品导出 CSV
        // 商品下单输入项模板（M7 对齐 KASUSHOU 商品模板）
        Route::get('goods_tpl/index', 'admin.GoodsTplController/index');
        Route::post('goods_tpl/list', 'admin.GoodsTplController/list');
        Route::post('goods_tpl/create', 'admin.GoodsTplController/create');
        Route::post('goods_tpl/save/:id', 'admin.GoodsTplController/save');
        Route::post('goods_tpl/delete/:id', 'admin.GoodsTplController/delete');
        // 行内快捷改值（状态开关）——CurdTrait 已实现，缺注册就是线上 404
        Route::post('goods_tpl/modify/:id', 'admin.GoodsTplController/modify');
        // 定价模板（M7 对齐 KASUSHOU pricereadydata）
        Route::get('price_ready/index', 'admin.PriceReadyController/index');
        Route::post('price_ready/create', 'admin.PriceReadyController/create');
        Route::post('price_ready/save/:id', 'admin.PriceReadyController/save');
        Route::post('price_ready/delete/:id', 'admin.PriceReadyController/delete');
        Route::post('price_ready/modify/:id', 'admin.PriceReadyController/modify'); // 行内快捷改值
        Route::get('price_ready/type_list', 'admin.PriceReadyController/type_list');
        Route::post('goods/goods_type', 'admin.GoodsController/goods_type');
        Route::post('goods/provide_type', 'admin.GoodsController/provide_type');
        Route::post('goods/default_tags_list', 'admin.GoodsController/default_tags_list');

        // 商品分类（权限点 category/*）
        Route::get('category/index', 'admin.GoodsCategoryController/index');
        Route::post('category/list', 'admin.GoodsCategoryController/list');
        Route::post('category/create', 'admin.GoodsCategoryController/create');
        Route::post('category/save/:id', 'admin.GoodsCategoryController/save');
        Route::post('category/delete/:id', 'admin.GoodsCategoryController/delete');
        Route::post('category/modify/:id', 'admin.GoodsCategoryController/modify');

        // 卡密库存（权限点 card/* card_cate/* card_history/*）
        Route::get('card/index', 'admin.CardController/index');
        Route::post('card/create', 'admin.CardController/create');
        Route::post('card/save', 'admin.CardController/save');
        Route::post('card/delete/:id', 'admin.CardController/delete');
        Route::post('card/delete_all', 'admin.CardController/delete_all');
        Route::get('card_cate/index', 'admin.CardCateController/index');
        Route::post('card_cate/list', 'admin.CardCateController/list');
        Route::post('card_cate/create', 'admin.CardCateController/create');
        Route::post('card_cate/save/:id', 'admin.CardCateController/save');
        Route::post('card_cate/delete/:id', 'admin.CardCateController/delete');
        Route::get('card_history/index', 'admin.CardHistoryController/index');

        // 品牌标签（权限点 goods_tags/*）
        Route::get('goods_tags/index', 'admin.GoodsTagsController/index');
        Route::post('goods_tags/list', 'admin.GoodsTagsController/list');
        Route::post('goods_tags/create', 'admin.GoodsTagsController/create');
        Route::post('goods_tags/save/:id', 'admin.GoodsTagsController/save');
        Route::post('goods_tags/delete/:id', 'admin.GoodsTagsController/delete');
        Route::post('goods_tags/modify/:id', 'admin.GoodsTagsController/modify');

        // ── M2 交易模块 ──────────────────────────────────────
        // 订单管理（权限点 order/*）
        Route::get('order/index', 'admin.OrderController/index');
        Route::get('order/info/:id', 'admin.OrderController/info');
        Route::get('order/logs/:id', 'admin.OrderController/logs');
        Route::get('order/goods/:id', 'admin.OrderController/goods');
        Route::post('order/dual/:id', 'admin.OrderController/dual');
        Route::post('order/delete/:id', 'admin.OrderController/delete');
        Route::post('order/modify/:id', 'admin.OrderController/modify');
        Route::post('order/status_type', 'admin.OrderController/status_type');
        // 页签数量角标（M8 UI 对齐；权限点见 mks_m8b.sql）
        Route::get('order/status_counts', 'admin.OrderController/statusCounts');
        Route::post('order/pay_type', 'admin.OrderController/pay_type');
        Route::post('order/sync_order/:id', 'admin.OrderController/sync_order');
        Route::post('order/do_get_order', 'admin.OrderController/do_get_order'); // 后台补单
        Route::post('order/no_bu_order', 'admin.OrderController/no_bu_order');   // 停止补单
        Route::get('order/export', 'admin.OrderController/export');              // M7 订单导出 CSV
        // 售后/投诉管理（M7 对齐 KASUSHOU 投诉管理）
        Route::get('complain/index', 'admin.ComplainController/index');
        Route::get('complain/read/:id', 'admin.ComplainController/read');
        Route::post('complain/dual/:id', 'admin.ComplainController/dual');
        Route::get('complain/export', 'admin.ComplainController/export');
        Route::get('complain/type_list', 'admin.ComplainController/type_list');
        // 财务对账（M7 对齐 KASUSHOU moneyday / 渠道对账）
        Route::get('money_day/index', 'admin.MoneyDayController/index');
        Route::post('money_day/update', 'admin.MoneyDayController/update');
        Route::get('money_day/channel_index', 'admin.MoneyDayController/channel_index');
        Route::post('money_day/channel_update', 'admin.MoneyDayController/channel_update');
        Route::get('money_day/export', 'admin.MoneyDayController/export');

        // 对接渠道（权限点 docking/*；M3 上游 v2api）
        Route::get('docking/index', 'admin.DockingController/index');
        Route::post('docking/list', 'admin.DockingController/list');
        Route::post('docking/create', 'admin.DockingController/create');
        Route::post('docking/save/:id', 'admin.DockingController/save');
        Route::post('docking/delete/:id', 'admin.DockingController/delete');
        Route::post('docking/modify/:id', 'admin.DockingController/modify');
        Route::post('docking/user_money', 'admin.DockingController/user_money');
        Route::post('docking/goods_list', 'admin.DockingController/goods_list');
        Route::post('docking/goods_dual', 'admin.DockingController/goods_dual');
        Route::post('docking/sync_stock', 'admin.DockingController/sync_stock'); // 渠道库存/成本补货同步
        Route::get('docking/log_index', 'admin.DockingController/log_index');

        // ── M5 客服工作台 ─────────────────────────────────────
        Route::get('kefu/index', 'admin.KefuController/index');
        Route::get('kefu/messages', 'admin.KefuController/messages');
        Route::post('kefu/reply', 'admin.KefuController/reply');
        Route::post('kefu/close', 'admin.KefuController/close');

        // ── M4 会员分销模块 ──────────────────────────────────
        // 会员管理（权限点 member/*）
        Route::get('member/index', 'admin.MemberController/index');
        Route::get('member/read/:id', 'admin.MemberController/read');
        Route::post('member/create', 'admin.MemberController/create');
        Route::post('member/save/:id', 'admin.MemberController/save');
        Route::post('member/delete/:id', 'admin.MemberController/delete');
        Route::post('member/restore/:id', 'admin.MemberController/restore');
        Route::post('member/unbind/:id', 'admin.MemberController/unbind');
        Route::post('member/reset_password/:id', 'admin.MemberController/reset_password');
        Route::post('member/status_type', 'admin.MemberController/status_type');

        // 会员等级（权限点 member_level/*）
        Route::get('member_level/index', 'admin.MemberLevelController/index');
        Route::post('member_level/list', 'admin.MemberLevelController/list');
        Route::post('member_level/create', 'admin.MemberLevelController/create');
        Route::post('member_level/save/:id', 'admin.MemberLevelController/save');
        Route::post('member_level/delete/:id', 'admin.MemberLevelController/delete');
        Route::post('member_level/modify/:id', 'admin.MemberLevelController/modify');

        // 用户权限模板（M7 对齐 KASUSHOU 用户密价/限价/商品权限）
        Route::get('user_price_tpl/index', 'admin.UserPriceTplController/index');
        Route::get('user_price_tpl/read/:id', 'admin.UserPriceTplController/read');
        Route::post('user_price_tpl/create', 'admin.UserPriceTplController/create');
        Route::post('user_price_tpl/save/:id', 'admin.UserPriceTplController/save');
        Route::post('user_price_tpl/delete/:id', 'admin.UserPriceTplController/delete');
        Route::post('user_price_tpl/modify/:id', 'admin.UserPriceTplController/modify');

        // 提现审核（权限点 member_collect/*）
        Route::get('member_collect/index', 'admin.MemberCollectController/index');
        Route::post('member_collect/dual/:id', 'admin.MemberCollectController/dual');

        // 佣金记录（权限点 commission/*）
        Route::get('commission/index', 'admin.CommissionController/index');
        Route::post('commission/settle/:id', 'admin.CommissionController/settle');

        // 资金明细（权限点 member_money/*，详情抽屉「资金明细」页签）
        Route::get('member_money/index', 'admin.MemberMoneyController/index');

        // ── M5 装修模块 ──────────────────────────────────────
        // DIY 页面（权限点 diy/*）
        Route::get('diy/index', 'admin.DiyController/index');
        Route::get('diy/read/:id', 'admin.DiyController/read');
        Route::post('diy/save/:id', 'admin.DiyController/save');
        Route::get('diy/components', 'admin.DiyController/components');

        // ── M6 分站模块 ──────────────────────────────────────
        // 分站管理（权限点 vip/*）
        Route::get('vip/index', 'admin.VipSiteController/index');
        Route::get('vip/read/:id', 'admin.VipSiteController/read');
        Route::post('vip/create', 'admin.VipSiteController/create');
        Route::post('vip/save/:id', 'admin.VipSiteController/save');
        Route::post('vip/delete/:id', 'admin.VipSiteController/delete');
        // 分站定价/订单/结算/配置/域名（M6）
        Route::get('vip/goods_price_index', 'admin.VipSiteController/goods_price_index');
        Route::post('vip/goods_price_save', 'admin.VipSiteController/goods_price_save');
        Route::post('vip/goods_price_clear', 'admin.VipSiteController/goods_price_clear');
        Route::get('vip/order_index', 'admin.VipSiteController/order_index');
        Route::get('vip/settlement_index', 'admin.VipSiteController/settlement_index');
        Route::post('vip/settlement_settle', 'admin.VipSiteController/settlement_settle');
        Route::get('vip/config_read', 'admin.VipSiteController/config_read');
        Route::post('vip/config_save', 'admin.VipSiteController/config_save');
        Route::get('vip/domain_index', 'admin.VipSiteController/domain_index');
        Route::post('vip/domain_save', 'admin.VipSiteController/domain_save');
        Route::post('vip/domain_delete', 'admin.VipSiteController/domain_delete');

        // ── M6 商户模块 ──────────────────────────────────────
        // 商户管理（权限点 merchant/*）
        Route::get('merchant/index', 'admin.MerchantController/index');
        Route::get('merchant/read/:id', 'admin.MerchantController/read');
        Route::post('merchant/create', 'admin.MerchantController/create');
        Route::post('merchant/save/:id', 'admin.MerchantController/save');
        Route::post('merchant/status', 'admin.MerchantController/status');
        Route::get('merchant/member_options', 'admin.MerchantController/member_options');
        Route::get('merchant/supply_flow', 'admin.MerchantController/supply_flow');
        Route::get('merchant/settlement_index', 'admin.MerchantController/settlement_index');
        // 入驻审核（权限点 merchant_apply/*）
        Route::get('merchant_apply/index', 'admin.MerchantApplyController/index');
        Route::get('merchant_apply/read/:id', 'admin.MerchantApplyController/read');
        Route::post('merchant_apply/audit/:id', 'admin.MerchantApplyController/audit');

        // ── M6 插件模块 ──────────────────────────────────────
        // 插件管理（权限点 addon/*；MVP 仅本地目录安装）
        Route::get('addon/index', 'admin.AddonController/index');
        Route::get('addon/scan', 'admin.AddonController/scan');
        Route::get('addon/read/:id', 'admin.AddonController/read');
        Route::get('addon/hooks', 'admin.AddonController/hooks');
        Route::post('addon/install', 'admin.AddonController/install');
        Route::post('addon/enable', 'admin.AddonController/enable');
        Route::post('addon/disable', 'admin.AddonController/disable');
        Route::post('addon/uninstall', 'admin.AddonController/uninstall');
        Route::post('addon/config_save', 'admin.AddonController/config_save');

        // ── M8 运营统计 ──────────────────────────────────────
        // 首页看板 / 交易分析 / 商品统计 / 用户统计（权限点已在种子登记：api_url 为根级串，故此处不带模块前缀）
        // 规则值必须写完整控制器名 admin.StaticsController（与其它 M6+ 模块一致）
        Route::get('index_statics', 'admin.StaticsController/indexStatics');
        Route::get('buy_statics', 'admin.StaticsController/buyStatics');
        Route::get('buy_statics_trend', 'admin.StaticsController/buyStaticsTrend');
        Route::get('buy_statics_today', 'admin.StaticsController/buyStaticsToday');
        Route::get('goods_statics', 'admin.StaticsController/goodsStatics');
        Route::get('goods_statics_list', 'admin.StaticsController/goodsStaticsList');
        Route::get('goods_statics_trend', 'admin.StaticsController/goodsStaticsTrend');
        Route::get('user_statics', 'admin.StaticsController/userStatics');
        Route::get('user_statics_trend', 'admin.StaticsController/userStaticsTrend');
        // 系统更新（权限点 update/*；M9 构建信息 + 更新器；GitHub 在线更新 update/github/*）
        Route::get('update/info', 'admin.UpdateController/info');
        Route::post('update/validate', 'admin.UpdateController/validate');
        Route::post('update/apply', 'admin.UpdateController/apply');
        Route::get('update/backups', 'admin.UpdateController/backups');
        Route::post('update/github_check', 'admin.UpdateController/githubCheck');
        Route::post('update/github_download', 'admin.UpdateController/githubDownload');
        Route::get('update/github_cfg', 'admin.UpdateController/githubCfg');
        Route::post('update/github_cfg', 'admin.UpdateController/githubCfgSave');
        Route::post('update/github_cfg_remove', 'admin.UpdateController/githubCfgRemove');

        // 物化表手动回算（权限点 statics_aggregate，M8 新增登记）
        Route::post('statics_aggregate', 'admin.StaticsController/aggregate');
    })->middleware([
        \mks\middleware\AdminToken::class,
        \mks\middleware\AdminAuth::class,
        \mks\middleware\AdminLog::class,
    ]);
})->middleware([\mks\middleware\Cors::class]);
