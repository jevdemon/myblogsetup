<?php

if (!empty($vars['contentTypes']) && is_array($vars['contentTypes'])) {

    ?>
        <div class="buttonBar">
        <div class="row ">
        <div class="col-md-12">
        <div id="contentTypeButtonBar">
        <?php

        foreach ($vars['contentTypes'] as $contentType) {
            /* @var Idno\Common\ContentType $contentType */
            $entityType = $contentType->camelCase($contentType->getEntityClassName());
            // Only show the content types I use. Add short class names here to bring buttons back
            // (e.g. 'Photo', 'Bookmark'). Hiding a button does not delete anything.
            if (!in_array($contentType->getEntityClassName(), ['Status', 'Entry'])) { continue; }
            ?>

                    <a class="contentTypeButton" id="<?php echo $contentType->getClassSelector() ?>Button"
                       href="<?php echo $contentType->getEditURL() ?>"
                       onclick="event.preventDefault(); contentCreateForm('<?php echo $entityType ?>', '<?php echo $contentType->getEditURL() ?>'); return false;">
                        <span class="contentTypeLogo"><?php echo $contentType->getIcon() ?></span>

                    </a>

                    <!--<?php echo $contentType->getTitle() ?>-->

                <?php

        }

        ?>
            <a class="contentTypeButton" id="LinkblogPostButton" href="<?php echo \Idno\Core\Idno::site()->config()->getDisplayURL() ?>linkblog-post.php" title="New linkblog entry" aria-label="New linkblog entry"><span class="contentTypeLogo"><i class="fa fa-link"></i></span></a>
            <br class="clearall" style="line-height: 0em"/>
        </div>
    <?php

}

?>
    </div>
    </div>
    <div class="row">
        <div class="col-md-12">
            <div id="contentCreate"></div>
        </div>
    </div>
</div>

<a name="feed"></a>
