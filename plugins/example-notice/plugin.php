<?php
// Example shortcode: [vlc_notice text="Hello from a plugin"]
add_shortcode('vlc_notice', function(array $attrs, string $content): string {
    $text = trim((string)($attrs['text'] ?? $content ?? ''));
    if ($text === '') $text = 'This content was rendered by a VLC plugin.';
    return '<div style="padding:16px 18px;border-left:4px solid var(--secondary);background:#f4f9fc;margin:18px 0"><strong>'.h($text).'</strong></div>';
});

register_plugin_admin_page('example-notice-help','Example Plugin',function(): void {
    echo '<section class="admin-card"><h2>Example VLC Notice plugin</h2><p>This plugin proves the new plugin system is working without changing any existing VLC page.</p><div class="help-box">Add <code>[vlc_notice text="Hello from my plugin"]</code> inside any page HTML. You can use this example folder as a starting point for future custom functionality.</div></section>';
});
