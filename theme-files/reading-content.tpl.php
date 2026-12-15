<?php
// "Currently reading" sidebar block, fed by the Goodreads "Currently Reading" widget.
// Order of sources: fresh cache (1 hour) > Goodreads > stale cache > gfx/reading.txt
// reading.txt lines look like:  Title | Author | link   (author and link optional)

$grUserId = 'YOUR_GOODREADS_USER_ID';   // the number in goodreads.com/user/show/<ID>-yourname
$grShelf  = 'currently-reading';
$grMax    = 12;

$base      = dirname(__FILE__, 6);              // .../public_html/blog
$gfxDir    = $base . '/gfx';
$cacheFile = $gfxDir . '/reading-gr-cache.json';
$textFile  = $gfxDir . '/reading.txt';
$cacheTtl  = 3600;

$books = array();

// 1. fresh cache
if (is_file($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTtl) {
    $c = json_decode(@file_get_contents($cacheFile), true);
    if (is_array($c) && count($c)) $books = $c;
}

// 2. Goodreads widget
if (!count($books)) {
    $url = 'https://www.goodreads.com/review/custom_widget/' . $grUserId . '.Currently%20Reading'
         . '?cover_position=left&cover_size=small&num_books=' . $grMax
         . '&order=d&shelf=' . $grShelf
         . '&show_author=1&show_cover=1&show_rating=0&show_review=0&show_tags=0&show_title=1'
         . '&sort=date_added&widget_id=' . time() . '&widget_title_size=medium&widget_width=medium';
    $js = '';
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_USERAGENT      => 'Mozilla/5.0',
        ));
        $js = (string) curl_exec($ch);
        curl_close($ch);
    }
    if ($js !== '') {
        $html  = stripcslashes($js);
        $parts = preg_split('/class="gr_custom_each_container_\d+"/', $html);
        array_shift($parts);
        foreach ($parts as $p) {
            $title = '';
            if (preg_match('/<a[^>]*\btitle="([^"]+)"[^>]*href="[^"]*review\/show\/(\d+)/', $p, $m)) {
                $title = $m[1]; $id = $m[2];
            } elseif (preg_match('/class="gr_custom_title_\d+">\s*<a[^>]*href="[^"]*review\/show\/(\d+)[^"]*"[^>]*>([^<]+)</', $p, $m)) {
                $title = $m[2]; $id = $m[1];
            }
            if ($title === '') continue;
            $author = '';
            if (preg_match('/class="gr_custom_author_\d+">\s*by\s*<a[^>]*>([^<]+)</', $p, $m)) $author = $m[1];
            // public book page (the review page asks for a Goodreads login)
            $link = 'https://www.goodreads.com/review/show/' . $id;
            if (preg_match('#/books/\d+[a-z]/(\d+)\.#', $p, $m)) {
                $link = 'https://www.goodreads.com/book/show/' . $m[1];
            }
            $books[] = array(
                html_entity_decode(trim($title), ENT_QUOTES, 'UTF-8'),
                html_entity_decode(trim($author), ENT_QUOTES, 'UTF-8'),
                $link,
            );
        }
        if (count($books)) @file_put_contents($cacheFile, json_encode($books));
    }
}

// 3. stale cache
if (!count($books) && is_file($cacheFile)) {
    $c = json_decode(@file_get_contents($cacheFile), true);
    if (is_array($c) && count($c)) $books = $c;
}

// 4. manual fallback file
if (!count($books) && is_file($textFile)) {
    foreach (file($textFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $f = array_map('trim', explode('|', $line));
        if ($f[0] === '') continue;
        $books[] = array($f[0], isset($f[1]) ? $f[1] : '', isset($f[2]) ? $f[2] : '');
    }
}

if (count($books)) {
    echo '<div style="border-top:1px solid #ddd;margin:14px 0 16px;padding-top:10px;font-size:.88em">';
    echo '<strong>Currently Reading</strong>';
    echo '<ul style="margin:0 !important;padding:0 0 0 18px !important;list-style:disc !important">';
    foreach (array_slice($books, 0, $grMax) as $b) {
        $t = htmlspecialchars($b[0], ENT_QUOTES, 'UTF-8');
        $a = htmlspecialchars($b[1], ENT_QUOTES, 'UTF-8');
        $l = htmlspecialchars($b[2], ENT_QUOTES, 'UTF-8');
        $inner = $l !== '' ? '<a href="' . $l . '"' . ($a !== '' ? ' title="' . $a . '"' : '') . '>' . $t . '</a>' : $t;
        echo '<li style="margin:0 0 3px !important;padding:0 !important;line-height:1.3 !important;list-style:disc !important">' . $inner . '</li>';
    }
    echo '</ul></div>';
}
