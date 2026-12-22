<?php

/**
 * @package     Joomla.Administrator
 * @subpackage  com_jogallery
 *
 * @copyright   Copyright (C) 2015 - 2025 JL TRYOEN All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('JPATH_BASE') or die;

$id = $displayData['id'];
$listfiles = $displayData['listfiles'];
$options = $displayData['options'];
$page = $options['page'] ?? -1;

$escape = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<!-- layout fancybox -->
<div id="jogallerylog<?php echo $escape($id); ?>" class="form-group">&nbsp;</div>
<div id="jogallery<?php echo $escape($id); ?>" class="form-group" style="height:auto">
    <?php foreach ($listfiles as $index => $file) :
        $extension = strtolower(pathinfo($file['basename'], PATHINFO_EXTENSION));
        $isVideo = in_array($extension, array('mp4', 'm2ts', 'mov'), true);
        $caption = '';
        if ($file['moddate'] != -1) {
            $caption = '<b>' . date('j/n/Y', (int) $file['moddate']) . ' </b>';
        }
        $caption .= $file['comment'];
        $autoclick = ($page != -1 && $index == $page - 1);
        ?>
        <a data-fancybox="gallery"<?php echo $autoclick ? ' autoclick' : ''; ?>
            <?php echo $isVideo ? 'loading="lazy" ' : ''; ?>
            href="<?php echo $escape($file['urlfilename']); ?>"
            data-caption="<?php echo $escape($caption); ?>">
            <?php if ($isVideo) : ?>
                <span class="parent"><img class="image2" width="128" loading="lazy"
                    id="<?php echo $escape($file['filename']); ?>"
                    src="<?php echo $escape($file['urlshortfilename']); ?>" /><i class="fa-solid fa-video image1"></i></span>
            <?php else : ?>
                <img loading="lazy" id="<?php echo $escape($file['filename']); ?>"
                    src="<?php echo $escape($file['urlshortfilename']); ?>" />
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
</div>
<!-- layout fancybox end -->
