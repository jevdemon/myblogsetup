# Idno Blog Customizations

Backup of custom files for my Idno (formerly Known) install at evdemon.org/blog.
I've got another repo that adds better Markdown support to Known [here](https://github.com/jevdemon/idno-markdown).
I've got a third Idno-related repo that adds async Webmention support to Known [here](https://github.com/jevdemon/idno-async-webmentions)

## Install context

- Idno version: 1.6.4
- Theme: Black (displays as "Tabula Rasa")
- PHP: 8.3+
- Hosting: shared cPanel (Reclaim Hosting), subdirectory install

## Install steps (from scratch)

1. Run: composer create-project idno/known . -s dev (falls back to stable 1.6.4)
2. Set PHP 8.3+ for the directory via .htaccess, adding this block:

       <IfModule mime_module>
           AddHandler application/x-httpd-ea-php83 .php
       </IfModule>

3. Create a MySQL database and run the web installer.

## What's in this repo

- theme-files/ — goes in Themes/Black/templates/default/shell/ in the Idno install
  - footerjavascript.tpl.php — custom rich text editor (contenteditable-based, replaces Idno's broken TinyMCE integration), paragraph/heading permalinks, broken-preview auto-hider
  - aftercontainer.tpl.php — About and Linkblog sidebar layout/CSS
  - about-content.tpl.php — bio text + daily-rotating photo (PHP picks a file from gfx/bio-photos/ based on day of year)
  - blogroll-content.tpl.php — static blogroll links
  - linkblog-content.tpl.php — fetches and caches a FeedLand RSS river
- endpoints/ — goes in the Idno install's web root (same level as index.php)
  - simple-upload.php — authenticated photo upload endpoint (checks real Idno login via Idno::site()->session()->isLoggedIn())
  - rotate-photo.php — server-side photo rotation via GD
  - append-to-post.php — appends new content to an existing post using Idno's own Entry model and publish() method (requires registering a stub Page object first — see comments in file — to work around a bug in Idno's syndication step when publish() is called outside a normal request)
  - list-recent-posts.php — lists the 3 most recent posts, used by the append flow
- custom.css — goes in Known's admin → Custom CSS panel

## Known upstream bugs these files work around

- TinyMCE editor fails to init ($(...).tinymce is not a function) — hence the custom editor
- Entity::publish() crashes with "Call to a member function getInput() on false" when called outside a normal page request (no currentPage() set) — hence the stub Page workaround in append-to-post.php

## What's in this repo (additions)

**endpoints/**
- `anon-comment.php` - public comment form handler. Saves a pending comment outside the web root and emails the owner.
- `anon-comment-moderate.php` - owner-only approve/delete page for pending comments.

**theme-files/**
- `comment-main.tpl.php` - comment form template. Signed-in users get Known's form, visitors get the public form.
- `toolbar-links.tpl.php` - adds a Linkblog link to the mobile menu.
- `content-create.tpl.php` - content-type button bar: hides unused types and adds a link-post button.
- `reading-content.tpl.php` - "Currently Reading" list from a Goodreads shelf, with caching and fallbacks.
- `about-content.tpl.php` - updated to include the reading list under the bio text.

**docs/**
- `public-comments.md` - how public, moderated comments work, install, email setup, spam protection.
- `navigation-and-buttons.md` - mobile menu link and trimmed button bar.
- `goodreads-sidebar.md` - how the Goodreads-fed sidebar works and what went wrong along the way.
- `background-webmentions.md` - sending webmentions from a cron job instead of on save.

## Install steps (additions)

Public comments (details in `docs/public-comments.md`):

1. Copy `endpoints/anon-comment.php` and `endpoints/anon-comment-moderate.php` into the Known folder.
2. Copy `theme-files/comment-main.tpl.php` to
   `Themes/<YourTheme>/templates/default/entity/annotations/comment/main.tpl.php`.
3. In Known admin > Email settings, set a site email address (and SMTP details if needed) and use Test settings.
4. Submit a test comment in a private window, then approve it from the emailed link.

Menu and buttons (details in `docs/navigation-and-buttons.md`):

1. Copy `theme-files/toolbar-links.tpl.php` to `Themes/<YourTheme>/templates/default/shell/toolbar/links.tpl.php`.
2. Copy `theme-files/content-create.tpl.php` to `Themes/<YourTheme>/templates/default/content/create.tpl.php`.

## Known upstream gaps these files work around (additions)

- Known only accepts comments from signed-in users, so visitors without accounts cannot comment.
- The mobile menu has no extension point beyond the empty `shell/toolbar/links` template, which these files use.
