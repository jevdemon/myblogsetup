# Background webmentions

Stock Idno sends webmentions for every link in a blog post while you wait for the save to finish. A post with
many links, or with slow or dead ones, can take minutes and hit PHP's execution limit.

This setup sends them in the background instead. Saving a post is fast, and the mentions go out within about a
minute from a cron job.

The code, patch, scripts and full install notes live in their own repo, so they can be offered to Known:
https://github.com/jevdemon/idno-async-webmentions

Proposal to Known: https://github.com/idno/idno/issues/3439

## What this blog uses

| Piece | Notes |
|---|---|
| `IdnoPlugins/Text/Entry.php` | Publish path queues `webmention/sendall` instead of calling `Webmention::pingMentions` directly. The delete path is unchanged. |
| `configuration/config.ini` | `event_queue = 'AsynchronousQueue'` |
| `~/run-known-queue.sh` | Wrapper: takes a lock, then runs Idno's queue worker once. |
| `~/known-subdir.php` | Defines `IDNO_SUBDIRECTORY` and `KNOWN_SUBDIRECTORY` for the command-line worker. |
| cron, every minute | `/bin/bash /home/youraccount/run-known-queue.sh` |

The wrapper is `scripts/run-queue.sh` from the repo above, with settings like these (replace the placeholders
with yours):

```
WEB_ROOT="/home/youraccount/public_html"
SUBDIR="blog"
DOMAIN="example.com"
PHP_BIN="/usr/local/bin/php"      # run `which php`
HELPER="$HOME/subdir-prepend.php"
```

## Why the subdirectory helper exists

Idno works out its subdirectory in `Idno/start.php`, which only `index.php` loads. The command-line worker
(`idno.php`) never loads it, so on a site served from `https://example.com/blog/` the worker calls
`https://example.com/service/queue/...` (no `/blog`) and fails with "Response from service endpoint was not json"
or "dispatched but may not have completed". The helper defines the constants before Idno starts.

## Things that tripped me up

- **PHP time limit.** One event took about 65 seconds to complete on this host. PHP's default limit is 30
  seconds, so raise `max_execution_time` for the site (for example in `.user.ini`).
- **`IDNO_NOMENTION`.** If any plugin defines this constant, Idno skips sending webmentions entirely. My Markdown
  cache plugin defined it while webmentions were off. Remove that line when you turn them back on.
- **Error log location.** PHP writes `error_log` in the folder the command ran from. The cron job runs from
  the web root, so its log is there and not in the Idno folder.
- **Updates overwrite `Entry.php`.** Keep the patch from the repo above and reapply it after updating Idno.

## Check it

1. Save a post with several links. The save should return in a second or two.
2. Run the worker by hand once (see step 6 of the other repo's README) and look for
   `Event ... completed.`
3. A webmention should arrive at a test receiver such as https://webmention.rocks/ within a minute or two.
