# Public (anonymous) comments for Idno/Known

Stock Idno only accepts comments from signed-in users. Visitors who are not signed in see no form at all,
so nobody comments. This adds a public form that works without an account. Every comment is held for approval.

Tested on Idno/Known with the Black theme. Paths below use `youraccount` and `example.com` as placeholders.

## How it works

1. A signed-out visitor sees a "Leave a comment" form (name, optional email, comment) under each public post.
   Signed-in users still get the normal Known comment form.
2. The form posts to `anon-comment.php`, which saves the comment as a JSON file in
   `/home/youraccount/pending-comments/` (outside the web root). Nothing is published yet.
3. The site owner gets an email with a link to `anon-comment-moderate.php`.
4. The moderation page requires the owner to be signed in. **Approve** publishes the comment as a normal Known
   reply (`addAnnotation('reply', ...)`). **Delete** removes it.
5. After approval or deletion the pending file, including the optional email, is deleted. The email is never
   published and is only visible in the notification email and on the moderation page.

The visitor is sent back to the form (`#public-comment`) with a short notice, so they stay at the comment area.

## Spam protection

- Hidden trap field (`website`): bots fill it in and are silently ignored.
- Signed timestamp: the form must have been loaded between 4 seconds and 24 hours before submitting.
  The signature uses Known's `site_secret`.
- At most 2 links per comment.
- Per-visitor limit of 5 pending comments per hour (IP is stored only as a keyed hash) and 200 pending in total.
- Comment text is shown with tags stripped and links marked `rel="nofollow"` by Known's own reply template.
- Moderation POSTs carry a per-comment token, so approving or deleting cannot be triggered by a forged request.

## Files

| Repo file | Install to (under your Known folder, e.g. `public_html/blog/`) |
|---|---|
| `endpoints/anon-comment.php` | `anon-comment.php` |
| `endpoints/anon-comment-moderate.php` | `anon-comment-moderate.php` |
| `theme-files/comment-main.tpl.php` | `Themes/<YourTheme>/templates/default/entity/annotations/comment/main.tpl.php` |

`comment-main.tpl.php` is a copy of Known's default template with the public form added for signed-out
visitors. If your theme already overrides this file, merge the `elseif ($object->access == 'PUBLIC')` block
into your version instead of replacing it.

## Install

```
cd ~/public_html/blog
# copy the three files to the locations above, then:
php -l anon-comment.php
php -l anon-comment-moderate.php
php -l Themes/YourTheme/templates/default/entity/annotations/comment/main.tpl.php
```

Each should print `No syntax errors detected`. The `pending-comments` folder is created on the first submission.
If your account cannot create it, create it yourself with mode 700.

## Email notifications

The notification uses Known's own mailer, so it needs working email settings (Known admin, Email settings):
a site email address, and SMTP details if your host's default mail does not work.

Example SMTP values (use your provider's documented values):

- SMTP host: `smtp.example.com`
- SMTP username: your full mailbox address
- SMTP password: the mailbox password, or an app-specific password if two-factor is on
- SMTP port: `465` with Secure connection `SSL` (or `587` with `TLS`)

Some providers reject mail unless the Site email address is the authenticated mailbox or one of its aliases.
Use the **Test settings** button on that page. If notifications do not arrive, pending comments are still saved in
`pending-comments/`, and you can open
`https://example.com/blog/anon-comment-moderate.php?id=<file name without .json>` while signed in.

Mail errors are written to `anon-comment-debug.log` next to the script. Consider blocking `*.log` files from
web access in `.htaccess`.

## Privacy wording

The form says the email is optional, never published, sold, or used for marketing. That matches the code:
the email is kept only in the pending file and the notification email, and removed on approval or deletion.
Do not claim it is "not saved": it is stored briefly while the comment waits for approval. Change the wording
if you later use the email for anything else.

## Notes

- Only comments on posts with public access are accepted.
- Commenters have no profile URL, so the comment shows a name only.
- Comments are plain text. HTML is stripped when displayed.
