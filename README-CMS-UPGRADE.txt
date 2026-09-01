VLC CMS V2 — REPLACEMENT FILES
================================

PURPOSE
-------
This is an additive upgrade for the existing Virtual Learning College (VLC) PHP/MySQL website.
It was built around the existing project structure and keeps the current pages, contact form, SMTP,
languages, submissions, uploads, navigation data and current URLs intact.

IMPORTANT BACKUP FIRST
----------------------
1. Copy C:\xampp\htdocs\vlc somewhere safe.
2. Export the current VLC database in phpMyAdmin.
3. Extract this ZIP.
4. Copy everything INSIDE the extracted folder into C:\xampp\htdocs\vlc\
5. Choose "Replace files in destination" when Windows asks.
6. Do NOT delete config/config.php and do NOT replace your uploads folder.
7. Open http://localhost/vlc/admin/ and then open the public website.
8. Press Ctrl + F5 once. The new code also cache-busts the changed CSS/JS automatically.

NO MANUAL SQL IMPORT
--------------------
The upgrade runs safely and repeatedly. It:
- creates mega_menus if missing;
- creates plugins if missing;
- adds pages.hero_image_path if missing;
- adds pages.hero_image_alt if missing;
- adds new settings only when they do not already exist.
Existing page/body/settings/database values are not bulk-replaced.

WHAT V2 ADDS / FIXES
--------------------

1) WORKING READING + ACCESSIBILITY TOOLKIT
   - Clean fixed drawer that does not squeeze labels/range controls together.
   - Website font, OpenDyslexic, Lexend, Atkinson Hyperlegible, Andika and Verdana reader.
   - Line height, letter spacing, word spacing and reading-width controls.
   - Yellow, blue, green, pink and cream colour overlays with strength control.
   - Reading ruler and line focus.
   - Bionic reading and alternating syllable-colour mode.
   - Browser text-to-speech: Read page, Read selection, Pause/resume and Stop.
   - Voice selector and speaking speed.
   - Selected-text shortcut: Alt + Shift + R.
   - Dark mode, high contrast, underline links, reduced motion and text-size controls.
   - Visitor settings are kept in localStorage in that browser.
   - "Reset all" returns the optional reading styles to the normal website presentation.

2) HOME PAGE BOXED YOUTUBE VIDEO
   - A large 16:9 boxed video appears directly after the home hero.
   - Rounded corners match the website style.
   - Default video:
     https://www.youtube.com/watch?v=zW4ThCp7Djw
   - Edit it from Admin > Website Settings > Homepage Video.
   - You can enable/disable it, replace the YouTube URL and change the accessible video title.

3) FULLER PAGE EDITING + PAGE MEDIA MANAGER
   - Admin > Pages still creates and edits pages.
   - New pages automatically work at slug.html.
   - Visual Preview and HTML modes remain available.
   - Every page editor now shows all image/video references used in that page at the bottom.
   - Each displayed media item can be replaced by uploading a new file OR entering another URL/path.
   - Recent Media is shown below the page so paths can be copied easily.
   - Page banner image can be uploaded/replaced separately for each inner page.
   - If no banner image is selected, VLC uses the first image in the page as the banner image automatically.

4) EQUAL, SMALLER INNER PAGE TITLE BANNERS
   - Inner-page title banners now use a consistent height instead of oversized title areas.
   - Title/content remains on the left.
   - A rounded image is displayed on the right on desktop.
   - Mobile stacks the image cleanly beneath the title.
   - Each page has its own banner image setting in Admin > Pages > Edit.

5) MEGA MENU BUILDER / NORMAL LINK SWITCHING
   Admin > Navigation:
   - edit labels and internal/external URLs;
   - open links in a new tab;
   - change active state;
   - move top-level items up/down;
   - move child cards up/down;
   - move an item from main navigation INTO any mega menu;
   - move a mega-menu child back to the main navigation;
   - move a child from one mega menu to another;
   - switch a top-level navigation item between "Normal link" and "Mega menu".

   Admin > Mega Menus:
   - edit every top-level mega menu independently;
   - enable/disable dropdown behavior;
   - edit mega-menu title, description, image and alt text;
   - upload a replacement mega-menu image directly;
   - move existing child cards between menus or back to the main navigation.

6) CURRICULUM STICKY PATHWAY SECTION
   - Keeps the "Scroll through each pathway" experience.
   - Left curriculum visual stays sticky on desktop.
   - As the reader reaches each pathway card, its image/title/code updates.
   - Active card receives a clearer state.
   - Tablet/mobile falls back to a normal non-sticky layout.

7) MEDIA PATH FIX
   - uploads/... and /uploads/... resolve under the current VLC base URL.
   - Old host URLs can resolve to the matching local upload when the same file exists locally.
   - This is intended to stop localhost/vlc media from accidentally becoming localhost/uploads/...

8) PLUGIN SYSTEM
   - Admin > Plugins.
   - Install a VLC plugin ZIP or copy a plugin folder into /plugins/.
   - Activate/deactivate without editing the core files.
   - Supports actions, filters, shortcodes and plugin admin pages.
   - The included example-notice plugin is inactive by default.
   - See README-PLUGIN-DEVELOPER.txt.

AFTER COPYING THE FILES
-----------------------
Check these in order:
1. http://localhost/vlc/
2. Open Reading tools and test Font, Spacing, Overlay, Line Focus and Read page.
3. Admin > Website Settings > Homepage Video.
4. Admin > Navigation — try moving one test item and then moving it back.
5. Admin > Mega Menus — review the About/Discover dropdown.
6. Admin > Pages > Curriculum — confirm the media list appears at the bottom.
7. Open curriculum.html and scroll through the pathways.
8. Check About Us and another inner page to confirm equal title-banner height + right image.

NOTES ABOUT READ ALOUD
----------------------
Read-aloud uses the browser's built-in Web Speech API. Available voices vary by Windows/browser.
Chrome/Edge normally expose installed system/browser voices. No paid API key is required.

ROLLBACK
--------
If anything unexpected happens, restore the backed-up VLC folder and database export.
The database upgrade is additive; it does not intentionally delete existing content.
