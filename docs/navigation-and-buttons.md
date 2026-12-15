# Mobile menu link and trimmed content buttons

Two small theme changes that need no plugin code.

## Mobile menu: link to the linkblog

On phones and tablets the gray menu button (the Bootstrap navbar toggle) opens the nav list. Known draws extra
nav items from a template hook, `shell/toolbar/links`, which upstream ships empty. Create it in your theme:

`theme-files/toolbar-links.tpl.php` -> `Themes/<YourTheme>/templates/default/shell/toolbar/links.tpl.php`

```
cd ~/public_html/blog
mkdir -p Themes/YourTheme/templates/default/shell/toolbar
# copy the file, then:
php -l Themes/YourTheme/templates/default/shell/toolbar/links.tpl.php
```

The `<li>` uses `visible-xs visible-sm` (Bootstrap 3), so it appears below desktop width only. On desktop
the linkblog sidebar already links to it. The URL is built from Known's site address, so it follows your install.
Change `linkblog.php` to whatever page you want to link.

## Content-type button bar: hide unused buttons, add a custom one

The row of circles under the nav comes from `content/create.tpl.php`. `theme-files/content-create.tpl.php`
replaces it in your theme:

`Themes/<YourTheme>/templates/default/content/create.tpl.php`

Changes from Known's default (this copy also has titles commented out, so only icons show):

- A filter line in the loop shows only the listed content types. Each type is identified by the short class name
  of its entity: `Status` for status updates and `Entry` for text posts. Add names to the list to bring buttons
  back (for example `'Photo'`, `'Bookmark'`). Hiding a button only removes it from this bar. It does not
  uninstall the plugin or hide existing posts.
- One extra circle after the loop links to a custom page (`linkblog-post.php`) using the same
  `contentTypeButton` styling, with a chain-link icon from Fork Awesome.

If the custom page does not exist on your site, remove that `<a>` line.
