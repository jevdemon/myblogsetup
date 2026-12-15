<?php

    $user = \Idno\Core\Idno::site()->session()->currentUser();
    $object = $vars['object'];

if (!empty($object)) {

    if (!empty($user)) {
        // Signed-in users: the normal Known comment form.
        ?>
    <div class="row annotation-add">
        <div class="col-md-2 owner h-card visible-md visible-lg">
            <a href="<?php echo $user->getDisplayURL() ?>" class="u-url icon-container"><img class="u-photo"
                                                                                      src="<?php echo $user->getIcon() ?>"
                                                                                      alt="<?php echo htmlspecialchars($user->getTitle()) ?>" /></a>
        </div>
        <div class="col-md-10 idno-comment-container">
            <form action="<?php echo \Idno\Core\Idno::site()->config()->getDisplayURL()?>annotation/post" method="post">
                <textarea name="body" placeholder="<?php echo \Idno\Core\Idno::site()->language()->_('Add a comment ...'); ?>" class="form-control mentionable ctrl-enter-submit"></textarea>
                <p style="text-align: right">
                <?php echo \Idno\Core\Idno::site()->actions()->signForm('annotation/post') ?>
                    <input type="hidden" name="object" value="<?php echo $object->getUUID()?>">
                    <input type="hidden" name="type" value="reply">
                    <input type="submit" class="btn btn-save" value="<?php echo \Idno\Core\Idno::site()->language()->_('Leave Comment'); ?>">
                </p>
            </form>
        </div>
    </div>
        <?php
    } elseif ($object->access == 'PUBLIC') {
        // Visitors: public form. Comments are held for the owner's approval.
        $secret = (string) \Idno\Core\Idno::site()->config()->site_secret;
        $ts     = time();
        $sig    = hash_hmac('sha256', $object->getUUID() . '|' . $ts, $secret);
        $notice = isset($_GET['comment']) ? (string) $_GET['comment'] : '';
        $notices = [
            'pending' => 'Thanks! Your comment is waiting for approval and will appear once it has been reviewed.',
            'invalid' => 'Sorry, that comment could not be accepted. Please check the fields (a name and a comment are required; at most two links) and try again.',
            'retry'   => 'Please wait a few seconds and send your comment again.',
        ];
        ?>
    <div class="row annotation-add" id="public-comment">
        <div class="col-md-10 col-md-offset-1 idno-comment-container">
            <?php if (isset($notices[$notice])) { ?>
                <p><strong><?php echo htmlspecialchars($notices[$notice]) ?></strong></p>
            <?php } ?>
            <h4>Leave a comment</h4>
            <form action="<?php echo \Idno\Core\Idno::site()->config()->getDisplayURL() ?>anon-comment.php" method="post">
                <p><input type="text" name="name" maxlength="80" required class="form-control" placeholder="Name (required)"></p>
                <p style="margin-bottom:0"><input type="email" name="email" maxlength="200" class="form-control" placeholder="Email (optional)"></p>
                <p style="font-size:0.85em !important;color:#666 !important;line-height:1.4 !important;margin-top:4px">Your email is optional. It is never published, sold, or used for marketing or spam. I only use it to reply to you directly.</p>
                <p><textarea name="body" required maxlength="5000" class="form-control" rows="5" placeholder="Your comment"></textarea></p>
                <p style="position:absolute;left:-9999px" aria-hidden="true"><label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
                <input type="hidden" name="object" value="<?php echo htmlspecialchars($object->getUUID()) ?>">
                <input type="hidden" name="ts" value="<?php echo $ts ?>">
                <input type="hidden" name="sig" value="<?php echo $sig ?>">
                <p style="text-align: right"><input type="submit" class="btn btn-save" value="Leave Comment"></p>
                <p><small>Comments are reviewed before they appear.</small></p>
            </form>
        </div>
    </div>
        <?php
    }

    // Prevent scope pollution
    unset($this->vars['action']);
}
