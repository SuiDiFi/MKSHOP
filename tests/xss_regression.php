<?php
// §5.5 XSS 回归：php tests/xss_regression.php [--fallback]（无数据库写入）。
declare (strict_types = 1);

$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (!is_file($autoload)) {
    // 兼容本机工作区根目录集中放置 vendor 的开发布局；生产仍优先用仓库内 vendor。
    $autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
}
$loader = require $autoload;
if (is_object($loader) && method_exists($loader, 'addPsr4')) {
    // 确保本仓库的 app/mks 优先于工作区根目录可能存在的旧副本。
    $loader->addPsr4('app\\', dirname(__DIR__) . '/app', true);
    $loader->addPsr4('mks\\', dirname(__DIR__) . '/mks', true);
}

use app\common\model\CmsArticle;
use app\common\model\DiyPage;
use app\common\model\Goods;
use app\common\model\Order;
use mks\util\HtmlSanitizer;

if (in_array('--fallback', $argv ?? [], true)) {
    $payload = '<img src=x onerror=alert(1)><strong>safe</strong>';
    $expected = htmlspecialchars($payload, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    $ok = HtmlSanitizer::clean($payload) === $expected
        && HtmlSanitizer::safeUrl('javascript:alert(1)') === '';
    echo $ok ? 'FALLBACK_PASS' . PHP_EOL : 'XSS_FALLBACK_FAIL' . PHP_EOL;
    exit($ok ? 0 : 1);
}

$bad = 0;
$check = static function (string $name, bool $ok) use (&$bad): void {
    if (!$ok) {
        echo 'ASSERT_FAIL ' . $name . PHP_EOL;
        $bad++;
    }
};

$format = '<p>Hello <strong>世界</strong> <a href="https://example.com/a?x=1&amp;y=2">link</a>'
    . '<img src="/uploads/a.png" alt="图"></p>';
$clean = HtmlSanitizer::clean($format);
$check('safe_format_strong', str_contains($clean, '<strong>世界</strong>'));
$check('safe_format_link', str_contains($clean, 'href="https://example.com/a?x=1&amp;y=2"'));
$check('safe_format_image', str_contains($clean, 'src="/uploads/a.png"'));

$payload = '<img src=x onerror=alert(1)><svg onload=alert(2)></svg>'
    . '<script>alert(3)</script><p onclick="alert(4)" onmouseover="alert(5)">safe</p>';
$clean = HtmlSanitizer::clean($payload);
$check('event_handlers_removed', !preg_match('/\son[a-z0-9_-]+\s*=/i', $clean));
$check('active_tags_removed', !preg_match('/<(?:script|svg)\b/i', $clean));
$check('safe_text_preserved', str_contains($clean, 'safe'));

$urls = '<a href="jav&#x61;script:alert(1)">bad</a>'
    . '<a href="java&#10;script:alert(2)">bad2</a>'
    . '<img src="data:text/html;base64,PHNjcmlwdD4=">'
    . '<a href="/relative?q=javascript:alert(3)">ok</a>';
$clean = HtmlSanitizer::clean($urls);
$check('javascript_urls_removed', !preg_match('/href\s*=\s*["\']?\s*(?:javascript|data):/i', $clean));
$check('encoded_javascript_removed', substr_count($clean, 'href=') === 1);
$check('relative_url_preserved', str_contains($clean, 'href="/relative?q=javascript:alert(3)"'));

$encoded = '<a href="&#x6a;avascript:alert(1)">a</a>'
    . '<a href="javascript&colon;alert(2)">b</a>'
    . '<a href="java&#9;script:alert(3)">c</a>'
    . '<img src="vbscript:msgbox(1)">';
$clean = HtmlSanitizer::clean($encoded);
$check('encoded_and_control_schemes_removed', substr_count($clean, 'href=') === 0
    && !preg_match('/<img\b[^>]*\bsrc\s*=/i', $clean));

$clean = HtmlSanitizer::clean('<iframe srcdoc="<script>alert(1)</script>">x</iframe>'
    . '<form action="javascript:alert(2)"><input autofocus onfocus=alert(3)><p>inside</p></form>'
    . '<object data="javascript:alert(4)"></object>');
$check('dangerous_containers_removed', !preg_match('/<(?:iframe|form|input|object)\b/i', $clean));

$clean = HtmlSanitizer::clean('<noscript><img src=x onerror=alert(1)></noscript>'
    . '<math><mtext><img src=x onerror=alert(2)></mtext></math>'
    . '<meta http-equiv="refresh" content="0;url=javascript:alert(3)">'
    . '<base href="javascript:alert(4)"><link rel="stylesheet" href="https://example.com/x.css">'
    . '<style>@import "https://example.com/x.css";</style>');
$check('parser_confusion_and_active_markup_removed', !preg_match('/<(?:noscript|math|mtext|meta|base|link|style|img)\b/i', $clean));

$clean = HtmlSanitizer::clean('<p style="color:#333;padding:12px;background-image:url(javascript:alert(1));width:expression(alert(2))">x</p>');
$check('safe_style_preserved', str_contains($clean, 'color:#333') && str_contains($clean, 'padding:12px'));
$check('unsafe_style_removed', !preg_match('/url\s*\(|expression\s*\(|background-image/i', $clean));
$clean = HtmlSanitizer::clean('<p style="color:e\\78pression(alert(1));padding:1px;background:u\\72l(https://example.com/x)">x</p>');
$check('css_escape_obfuscation_removed', !preg_match('/expression|url\s*\(|background:/i', $clean)
    && str_contains($clean, 'padding:1px'));

$clean = HtmlSanitizer::clean('<custom><b>safe</b></custom>');
$check('unknown_tag_unwrapped', !str_contains($clean, '<custom') && str_contains($clean, '<b>safe</b>'));

$table = '<table><thead><tr><th colspan="2">标题</th></tr></thead>'
    . '<tbody><tr><td rowspan="2" style="text-align:center">单元格</td></tr></tbody></table>';
$clean = HtmlSanitizer::clean($table);
$check('safe_table_preserved', str_contains($clean, '<table>') && str_contains($clean, 'colspan="2"')
    && str_contains($clean, 'rowspan="2"') && str_contains($clean, 'text-align:center'));
$clean = HtmlSanitizer::clean('<a href="https://example.com" target="_blank" rel="opener">外链</a>'
    . '<img src="/safe.png" srcset="javascript:alert(1)" onerror="alert(2)">');
$check('safe_link_hardened', str_contains($clean, 'rel="noopener noreferrer"') && !str_contains($clean, 'rel="opener"'));
$check('srcset_and_events_removed', !preg_match('/srcset|onerror/i', $clean));

$once = HtmlSanitizer::clean($payload . $format);
$check('idempotent', HtmlSanitizer::clean($once) === $once);
$check('safe_url_schemes', HtmlSanitizer::safeUrl('https://example.com') === 'https://example.com'
    && HtmlSanitizer::safeUrl('mailto:a@example.com') === 'mailto:a@example.com'
    && HtmlSanitizer::safeUrl('javascript:alert(1)') === '');

$goods = new Goods();
$goods->data(['goods_info' => $payload, 'goods_notice' => $payload, 'order_notice' => $payload], true);
$check('goods_write_sanitized', !str_contains(strtolower($goods->getData('goods_info')), 'onerror')
    && !str_contains(strtolower($goods->getData('goods_notice')), 'onload')
    && !str_contains(strtolower($goods->getData('order_notice')), 'onclick'));
$legacyGoods = new Goods();
$legacyGoods->data(['goods_info' => $payload], false);
$check('goods_legacy_output_sanitized', !str_contains(strtolower($legacyGoods->getAttr('goods_info')), 'onerror'));
$check('goods_legacy_to_array_sanitized', !str_contains(strtolower($legacyGoods->toArray()['goods_info']), 'onerror'));
$urlGoods = new Goods();
$urlGoods->data(['recharge_url' => 'javascript:alert(5)', 'demo_url' => 'https://example.com/demo'], true);
$check('goods_url_write_sanitized', $urlGoods->getData('recharge_url') === ''
    && $urlGoods->getData('demo_url') === 'https://example.com/demo');
$legacyUrlGoods = new Goods();
$legacyUrlGoods->data(['recharge_url' => 'javascript:alert(5)'], false);
$check('goods_url_legacy_output_sanitized', $legacyUrlGoods->getAttr('recharge_url') === '');

$article = new CmsArticle();
$article->data(['content' => $payload], true);
$check('article_write_sanitized', !str_contains(strtolower($article->getData('content')), 'onerror'));
$legacyArticle = new CmsArticle();
$legacyArticle->data(['content' => $payload], false);
$check('article_legacy_output_sanitized', !str_contains(strtolower($legacyArticle->getAttr('content')), 'onerror'));
$check('article_legacy_to_array_sanitized', !str_contains(strtolower($legacyArticle->toArray()['content']), 'onerror'));

$order = new Order();
$order->data(['recharge_url' => 'javascript:alert(6)'], true);
$check('order_url_write_sanitized', $order->getData('recharge_url') === '');
$legacyOrder = new Order();
$legacyOrder->data(['recharge_url' => 'javascript:alert(6)'], false);
$check('order_url_legacy_output_sanitized', $legacyOrder->getAttr('recharge_url') === '');
$check('order_url_legacy_to_array_sanitized', $legacyOrder->toArray()['recharge_url'] === '');

$components = [[
    'name' => 'RichText',
    'value' => ['html' => $payload],
], [
    'name' => 'Menus',
    'value' => ['list' => [['title' => '菜单', 'url' => 'javascript:alert(5)', 'icon' => '🔥']]],
]];
$diy = new DiyPage();
$diy->data(['value' => json_encode($components, JSON_UNESCAPED_UNICODE)], true);
$stored = json_decode($diy->getData('value'), true);
$check('diy_write_html_sanitized', !str_contains(strtolower($stored[0]['value']['html']), 'onerror'));
$check('diy_write_url_sanitized', $stored[1]['value']['list'][0]['url'] === '');
$check('diy_plain_text_preserved', $stored[1]['value']['list'][0]['icon'] === '🔥');
$legacyDiy = new DiyPage();
$legacyDiy->data(['value' => json_encode($components, JSON_UNESCAPED_UNICODE)], false);
$legacy = $legacyDiy->componentsValue();
$check('diy_legacy_output_sanitized', !str_contains(strtolower($legacy[0]['value']['html']), 'onerror')
    && $legacy[1]['value']['list'][0]['url'] === '');
$legacyJson = json_decode($legacyDiy->toArray()['value'], true);
$check('diy_legacy_to_array_sanitized', !str_contains(strtolower($legacyJson[0]['value']['html']), 'onerror')
    && $legacyJson[1]['value']['list'][0]['url'] === '');

if ($bad > 0) {
    echo 'XSS_REGRESS_FAIL bad=' . $bad . PHP_EOL;
    exit(1);
}
echo 'XSS_REGRESS_PASS' . PHP_EOL;
