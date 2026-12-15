# "Currently Reading" sidebar from Goodreads

The about sidebar lists the books on a Goodreads "Currently Reading" shelf, so it updates when the shelf does.

## Files

| Repo file | Install to (under the Known folder, e.g. `public_html/blog/`) |
|---|---|
| `theme-files/reading-content.tpl.php` | `Themes/<YourTheme>/templates/default/shell/reading-content.tpl.php` |
| `theme-files/about-content.tpl.php` | `Themes/<YourTheme>/templates/default/shell/about-content.tpl.php` |

`about-content.tpl.php` pulls the block in with one line, placed after the bio text:

```
<?php include dirname(__FILE__) . '/reading-content.tpl.php'; ?>
```

If you already have your own about template, add that line where you want the list and skip the second file.

## Setup

1. Find your numeric Goodreads user ID. It is the number in your profile address:
   `goodreads.com/user/show/<ID>-yourname`.
2. Open `reading-content.tpl.php` and set `$grUserId` to it.
3. Make sure the shelf is public and that the books are on a shelf called "Currently Reading".
4. Check the syntax and reload the blog:

```
php -l Themes/YourTheme/templates/default/shell/reading-content.tpl.php
```

## How it picks the books

In order, the first source that has books wins:

1. A cache file, `gfx/reading-gr-cache.json`, if it is less than an hour old.
2. Goodreads' "custom widget" endpoint (`/review/custom_widget/<ID>.Currently%20Reading`). The template
   downloads it, reads the book titles, authors and cover addresses from the HTML it returns, and saves the
   result to the cache.
3. The cache file even if it is stale, when Goodreads cannot be reached.
4. A manual list in `gfx/reading.txt`, one book per line: `Title | Author | link` (author and link are optional).

Each title links to the public Goodreads book page, and the author is the link's tooltip.

## Why the widget and not the shelf RSS feed

The shelf RSS address (`/review/list_rss/<ID>`) returned 404 for this account, so the template uses the widget
endpoint instead. Goodreads does not document this as an API. It may change or stop working, which is why the
fallbacks exist.

## Things that tripped me up

- **Links asked for a Goodreads login.** The per-book "review" page requires an account. The template reads the
  book ID from the cover image address and links to the public `/book/show/<id>` page instead. It falls back to
  the review link only if it cannot find that ID.
- **Old books kept appearing.** Goodreads returned a saved copy of the widget for an identical address. The
  request therefore adds a changing `widget_id` (the current time) and `order=d` (newest first).
- **Cache survives template upgrades.** If you change the template and the list still looks old, delete
  `gfx/reading-gr-cache.json` so it is rebuilt.
- **Hand-edited copies.** If you edit the file on the server (for example the heading), keep the same edits when
  you upload a newer version, or they will be overwritten.

## Tuning

- `$grMax` is how many books to show.
- `$cacheTtl` (seconds) controls how often Goodreads is asked. The default is one hour.
- The heading text and the list styling are in the last few lines of the template.

## Check it

1. Reload the blog and look for the "Currently Reading" heading under your bio text.
2. Move a book on Goodreads to or from "Currently Reading". After the cache expires, or after you delete
   `gfx/reading-gr-cache.json`, the list should change.
