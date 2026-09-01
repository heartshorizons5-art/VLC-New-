VLC PLUGIN DEVELOPER QUICK START
================================

Create:
plugins/my-plugin/plugin.json
plugins/my-plugin/plugin.php

Example plugin.json
-------------------
{
  "slug": "my-plugin",
  "name": "My VLC Plugin",
  "version": "1.0.0",
  "description": "Adds my custom functionality.",
  "author": "Your Name"
}

Useful hooks
------------
add_action('vlc_head', function(){
    echo '<link rel="stylesheet" href="...">';
});

add_action('vlc_footer', function(){
    echo '<script src="..."></script>';
});

add_action('vlc_before_header', function($slug,$page){ ... });
add_action('vlc_after_header', function($slug,$page){ ... });
add_action('vlc_before_main', function($slug,$page){ ... });
add_action('vlc_after_main', function($slug,$page){ ... });
add_action('vlc_before_footer', function($slug,$page){ ... });

Useful filters
--------------
add_filter('vlc_page_html', function($html,$page,$slug){
    return $html;
});

add_filter('vlc_body_classes', function($classes,$slug,$page){
    $classes[]='my-plugin-class';
    return $classes;
});

add_filter('vlc_admin_menu', function($menu){
    return $menu;
});

Shortcodes
----------
add_shortcode('my_box', function($attrs,$content,$tag){
    return '<div>'.h($content).'</div>';
});

Use in a page:
[my_box]Hello[/my_box]

Plugin admin page
-----------------
register_plugin_admin_page('my-plugin-settings','My Plugin',function(){
    echo '<section class="admin-card"><h2>My Plugin</h2></section>';
});

Plugin assets
-------------
Static CSS/JS/images can be placed inside your plugin folder and referenced with:
base_url('plugins/my-plugin/assets/file.css')

PHP and plugin.json files are blocked from direct web access by /plugins/.htaccess.

V2 NOTE
-------
Keep future functionality inside plugins where practical. This lowers the chance that a later feature
change will affect the core page renderer, forms, navigation or CMS.
