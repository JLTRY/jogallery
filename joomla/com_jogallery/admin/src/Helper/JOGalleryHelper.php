<?php

/**
 * @package  Joomla.Administrator
 * @subpackage  com_jogallery
 *
 * @copyright   Copyright (C) 2015 - 2025 JL TRYOEN All rights reserved.
 * @license  GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace JLTRY\Component\JOGallery\Administrator\Helper;


use Joomla\CMS\Date\Date;
use Joomla\CMS\Log\Log;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Image\Image;
use Joomla\CMS\Object\CMSObject;
use Joomla\CMS\Access\Access;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Component\ComponentHelper;

use JLTRY\Component\JOGallery\Administrator\Helper\JODirectoryHelper;
use JLTRY\Component\JOGallery\Administrator\Helper\JODirectory;
use JLTRY\Component\JOGallery\Administrator\Helper\JOGalleryImage;
use JLTRY\Component\JOGallery\Administrator\Helper\JParametersHelper;
use JLTRY\Component\JOGallery\Administrator\Helper\JThumbsHelper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects;



/**
 * JOGallery component helper.
 *
 * @param   string  $submenu  The name of the active view.
 *
 * @return  void
 *
 */
class JOGalleryHelper
{
    public static function loadLibrary($libraries = array('jquery' => true))
    {
        $document = Factory::getDocument();
        /** @var Joomla\CMS\WebAsset\WebAssetManager $wa */
        $wa = $document->getWebAssetManager();
        $wr = $wa->getRegistry();
        $wr->addExtensionRegistryFile("com_jogallery");
        $wr->addExtensionRegistryFile("lib_jltry");
        if ($document->getType() != 'html') {
            return;
        }
        if (isset($libraries['inline'])) {
            call_user_func_array([$wa, 'addInlineScript'], $libraries['inline']);
        }
        if (isset($libraries['jquery'])) {
            HTMLHelper::_('jquery.framework');
        }
        if (isset($libraries['bootstrap.tooltip'])) {
            HTMLHelper::_('bootstrap.tooltip');
        }
        if (isset($libraries['jimages'])) {
            $wa->useScript('com_jogallery.jimages');
            $wa->useStyle('com_jogallery.jimages');
        }
        if (isset($libraries['psw_images'])) {
            $wa->useScript('com_jogallery.psw_images');
            $wa->useStyle('com_jogallery.psw_images');
        }
        if (isset($libraries['jogallery'])) {
            $wa->useScript('com_jogallery.jogallery');
            $wa->useStyle('com_jogallery.jogallery');
        }
        if (isset($libraries['insertjogallery'])) {
            $wa->useScript('com_jogallery.insertjogallery');
        }
        if (isset($libraries['jselectdirs'])) {
            $wa->useScript('com_jogallery.jselectdirs');
        }
        if (isset($libraries['jdirectories'])) {
            $wa->useScript('com_jogallery.jdirectories');
        }
        if (isset($libraries['jthumbs'])) {
            $wa->useScript('com_jogallery.jthumbs');
        }
        if (isset($libraries['jrecthumbs'])) {
            $wa->useScript('com_jogallery.jrecthumbs');
        }
        if (isset($libraries['jcomments'])) {
            $wa->useScript('com_jogallery.jcomments');
        }
        if (isset($libraries['radiobox'])) {
            $wa->useScript('com_jogallery.radiobox');
        }
        if (isset($libraries['multicheckbox'])) {
            $wa->useScript('lib_jltry.multicheckbox');
            $wa->useStyle('lib_jltry.multicheckbox');
        }
        if (isset($libraries['fancybox'])) {
            $wa->useScript('fancybox');
            $wa->useStyle('fancybox');
        }
        if (isset($libraries['lazyload'])) {
            $wa->useScript('lazyload');
        }
        if (isset($libraries['photoswipe'])) {
            $wa->useScript('photoswipe');
            $wa->useStyle('photoswipe');
        }
    }

    public static function getVar(...$params)
    {

        if (version_compare(JVERSION, '4.0', 'ge')) {
            return call_user_func_array(array(Factory::getApplication()->getInput(), 'getVar'), $params);
        } else {
            return call_user_func_array('JRequest::getVar', $params);
        }
    }

    public static function jsonAnswer($data)
    {
        $Jsession = Factory::getSession();
        if ($Jsession != null) {
            ob_start();
            echo json_encode($data);
            $result = ob_get_contents();
            ob_end_clean();
        }
        ob_end_clean();
        header('Content-Type: application/json');
        header('Cache-Control: max-age=120, private, must-revalidate');
        header('Content-Disposition: attachment; filename="jogallery.json"');
        ob_end_clean();
        echo $result;
        Factory::getApplication()->close();
    }
    /**
     * Configure the Linkbar.
     */
    public static function addSubmenu($submenu)
    {
        // set some global property
        $document = Factory::getDocument();
        $document->addStyleDeclaration('.icon-48-jogallery ' .
                                       '{background-image: url(../media/com_jogallery/images/tux-48x48.png);}');
        if ($submenu == 'categories') {
            $document->setTitle(Text::_('COM_HELLOWORLD_ADMINISTRATION_CATEGORIES'));
        }
    }


    public static function authorise($what, $assetname = "com_jogallery")
    {
        return Factory::getApplication()->getIdentity()->authorise($what, $assetname);
    }


    /**
     * Get the actions
     */
    public static function getActions($messageId = 0)
    {
        $result = new CMSObject();
        if (empty($messageId)) {
            $assetName = 'com_jogallery';
        } else {
            $assetName = 'com_jogallery.message.' . (int) $messageId;
        }

        $actions = Access::getActionsFromFile(JPATH_COMPONENT_ADMINISTRATOR . '/access.xml');
        foreach ($actions as $action) {
            $result->set($action->name, self::authorise($action->name, $assetName));
        }

        return $result;
    }

    public static function joinPaths(...$spaths)
    {
        $arpath = array();
        $prefix = ($spaths[0][0] == DIRECTORY_SEPARATOR) ? DIRECTORY_SEPARATOR : "";
        foreach ($spaths as $spath) {
            array_push($arpath, ...array_filter(
                preg_split("~[/\\\\]+~", $spath),
                function ($k) {
                    return ($k != "" && $k != ".");
                }
            ));
        }
        $nbupper = 0;
        $arjoinpath = array();
        for ($i = count($arpath) - 1; $i >= 0;) {
            $spath = $arpath[$i];
            $prev = $i - 1;
            $found = false;
            $nbfound = 0;
            while (($spath == "..") && ($i >= 1)) {
                $nbfound++;
                $i = $i - 1;
                $spath = $arpath[$i];
            }
            if ($nbfound == 0) {
                array_push($arjoinpath, $spath);
                $i--;
            } else {
                $i = max(0, $i - $nbfound);
            }
        }

        return $prefix . implode(DIRECTORY_SEPARATOR, array_reverse($arjoinpath));
    }

    public static function getrootdir()
    {
        return self::joinPaths(JPATH_SITE, JParametersHelper::getrootdir());
    }

    public static function guessDate($filename, &$date)
    {
        if (
            preg_match('/IMG[-_](\d{4})(\d{2})(\d{2})[-_](\d{2})(\d{2})(\d{2}).*/', $filename, $re) ||
            preg_match('/PXL[-_](\d{4})(\d{2})(\d{2})[-_](\d{2})(\d{2})(\d{2}).*/', $filename, $re) ||
            preg_match('/VID[-_](\d{4})(\d{2})(\d{2})[-_](\d{2})(\d{2})(\d{2}).*/', $filename, $re)
        ) {
            $date = strtotime($re[1] . "-" . $re[2] . "-" . $re[3] . " " .
                            $re[4] . ":" . $re[5] . ":" . $re[6] . " UCT");
        } elseif (
            preg_match('/IMG[-_](\d{4})(\d{2})(\d{2}).*/', $filename, $re) ||
            preg_match('/PXL[-_](\d{4})(\d{2})(\d{2}).*/', $filename, $re) ||
            preg_match('/VID[-_](\d{4})(\d{2})(\d{2}).*/', $filename, $re)
        ) {
            $date = strtotime($re[1] . "-" . $re[2] . "-" . $re[3]  . " UCT");
        } else {
            $date = -1;
        }
    }


    public static function sortFile($a, $b)
    {
        return ($a['moddate'] - $b['moddate']);
    }


    public static function getFiles($rootdir, $directory, $media = "ALL", $startdate = -1, $enddate = -1)
    {
        $jogallerydir = JOGalleryHelper::joinPaths(JPATH_SITE, $rootdir, $directory);
        $jogalleryfile = JOGalleryHelper::joinPaths($jogallerydir, "gallery.csv");
        $exist = $modified = false;
        if (file_exists($jogalleryfile)) {
            $listfiles = JOGalleryImage::readcsv($jogalleryfile);
            $exist = true;
        } else {
            $listfiles = array();
        }
        foreach (JOGalleryImage::$IMG_EXTENSIONS as $ext) {
            foreach (glob($jogallerydir . "/*.$ext") as $filename) {
                $pathinfo = pathinfo($filename);
                $moddate = filemtime($filename);
                $exist = false;
                foreach ($listfiles as $file) {
                    if ($file->filename == $pathinfo['filename']) {
                        $exist = true;
                        break;
                    }
                }
                if ($exist) {
                    continue;
                }
                $modified = true;
                $exif = exif_read_data($filename);
                if (($exif !== false) && array_key_exists('DateTimeOriginal', $exif)) {
                    $moddate = strtotime($exif['DateTimeOriginal'] . " UCT");
                } else {
                    self::guessDate(basename($filename), $moddate);
                    if ($moddate == -1) {
                        $moddate = filemtime($filename);
                    }
                }
                $urlfilename = JThumbsHelper::getthumbformat("large", basename($filename));
                $urlshortfilename = JThumbsHelper::getthumbformat("small", basename($filename));
                array_push($listfiles, new JOGalleryImage(
                    JOGalleryHelper::joinPaths($rootdir, $directory),
                    $pathinfo['filename'],
                    basename($filename),
                    $moddate,
                    "",
                    $urlfilename,
                    $urlshortfilename,
                    true
                ));
            }
        }
        foreach (JOGalleryImage::$VIDEO_EXTENSIONS as $ext) {
            foreach (glob($jogallerydir . "/*.$ext") as $filename) {
                $pathinfo = pathinfo($filename);
                $moddate = filemtime($filename);
                $exist = false;
                foreach ($listfiles as $file) {
                    if ($file->filename == $pathinfo['filename']) {
                            $exist = true;
                            break;
                    }
                }
                if ($exist) {
                    continue;
                }
                $modified = true;
                $relative = true;
                self::guessDate($pathinfo['basename'], $moddate);
                $urlfilename = basename($filename);
                $urlshortfilename = JThumbsHelper::getthumbformat("small", $pathinfo['filename'] . ".jpg");
                if (!file_exists(JOGalleryHelper::joinPaths($jogallerydir, $urlshortfilename))) {
                    $urlshortfilename = "/images/th.webp";
                }
                array_push($listfiles, new JOGalleryImage(
                    JOGalleryHelper::joinPaths($rootdir, $directory),
                    $pathinfo['filename'],
                    basename($filename),
                    $moddate,
                    "",
                    $urlfilename,
                    $urlshortfilename,
                    $relative
                ));
            }
        }
        $cur_class = static::class;
        if (!$exist || $modified) {
            $listfilteredfiles = array();
            foreach ($listfiles as $file) {
                array_push($listfilteredfiles, JOGalleryImage::toArray($file, false));
            }
            usort($listfilteredfiles, array($cur_class,'sortFile'));
            JOGalleryImage::savecsv($jogalleryfile, $listfilteredfiles);
        }
        $listfilteredfiles = array();
        foreach ($listfiles as $file) {
            $moddate = $file->moddate;
            if (($startdate == -1) || (($moddate - $startdate) >= 0)) {
                if (($enddate == -1 ) ||  (($moddate != -1) && ($enddate - $moddate) >= 0)) {
                    //filter files
                    if (
                        ($media == "ALL") || ($file->video && ($media == "VIDEOS")) ||
                        (!$file->video && ($media == "IMAGES"))
                    ) {
                        array_push($listfilteredfiles, JOGalleryImage::toArray($file, true));
                    }
                }
            }
        }

        return $listfilteredfiles;
    }


    private static function getMissingThumbs($directory, $listfiles, $options)
    {
        if (!(bool) JParametersHelper::get('auto_thumb')) {
            return array();
        }
        $galleryDirectory = self::joinPaths(
            JPATH_SITE,
            $options['rootdir'] ?? JParametersHelper::getrootdir(),
            $directory
        );
        $missingThumbs = array();
        foreach ($listfiles as $file) {
            if (!empty($file['video'])) {
                continue;
            }
            $basename = basename($file['basename']);
            if (
                !file_exists(JThumbsHelper::getthumb($galleryDirectory, 'small', $basename)) ||
                !file_exists(JThumbsHelper::getthumb($galleryDirectory, 'large', $basename))
            ) {
                $missingThumbs[] = $basename;
            }
        }
        return array_values(array_unique($missingThumbs));
    }

    public static function outputfancybox($id, $directory, $listfiles, &$content, $options)
    {
        $sid = "jogallery" . $id;
        $autoThumb = (bool) JParametersHelper::get('auto_thumb');
        $missingThumbs = self::getMissingThumbs($directory, $listfiles, $options);
        if ($autoThumb) {
            $options['auto_thumb'] = true;
        }
        $content .= LayoutHelper::render(
            'jogallery',
            array('id' => $id),
            JPATH_ADMINISTRATOR . '/components/com_jogallery/layouts'
        );
        JOGalleryHelper::loadLibrary(array("jimages" => true, "fancybox" => true));
        $inlineDependencies = array('com_jogallery.jimages');
        if (count($missingThumbs)) {
            JOGalleryHelper::loadLibrary(array("jthumbs" => true));
            $inlineDependencies[] = 'com_jogallery.jthumbs';
        }
        $autoThumbScript = '';
        if (count($missingThumbs)) {
            $autoThumbScript = 'var missingThumbs = new thumbretriever($, ' .
                json_encode((string) $id) . ', ' .
                json_encode(Uri::root(true)) . ', ' .
                json_encode($options['site'] ?? Factory::getApplication()->isClient('site')) . ', ' .
                json_encode(base64_encode(utf8_encode($directory))) . ');
                missingThumbs.onchange($, ' .
                json_encode($missingThumbs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ');
                missingThumbs.startthumbs({"small_width": 0, "large_width": 0});';
        }
        JOGalleryHelper::loadLibrary(array("inline" => 
                                               array('(function($) {
                                                        $(document).ready(function() {
                                                              jimages_getimages($, "' .
                                                                  $sid . '", ' . json_encode($listfiles) .' ,' . json_encode($options).');
                                                              ' . $autoThumbScript . '
                                                              initfancybox($,' . json_encode($options) .' );
                                                          })})(jQuery);',
                                                    ['position' => 'after'],
                                                    [],
                                                    $inlineDependencies)));
    }

    public static function outputphotoswipe($id, $directory, $listfiles, &$content, $options)
    {
        $sid = "jogallery" . $id;
        $autoThumb = (bool) JParametersHelper::get('auto_thumb');
        $missingThumbs = self::getMissingThumbs($directory, $listfiles, $options);
        if ($autoThumb) {
            $options['auto_thumb'] = true;
        }
        $content .= LayoutHelper::render(
            'jogallery',
            array('id' => $id),
            JPATH_ADMINISTRATOR . '/components/com_jogallery/layouts'
        );
        JOGalleryHelper::loadLibrary(array("psw_images" => true, "photoswipe" => true));
        $moduleDependencies = array("photoswipe");
        $autoThumbScript = '';
        if (count($missingThumbs)) {
            JOGalleryHelper::loadLibrary(array("jthumbs" => true));
            $moduleDependencies[] = 'com_jogallery.jthumbs';
            $autoThumbScript = 'var missingThumbs = new thumbretriever($, ' .
                json_encode((string) $id) . ', ' .
                json_encode(Uri::root(true)) . ', ' .
                json_encode($options['site'] ?? Factory::getApplication()->isClient('site')) . ', ' .
                json_encode(base64_encode(utf8_encode($directory))) . ');
                missingThumbs.onchange($, ' .
                json_encode($missingThumbs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ');
                missingThumbs.startthumbs({"small_width": 0, "large_width": 0});';
        }
        JOGalleryHelper::loadLibrary(array("inline" => array('import {init_psw,psw_images_getimages} from "' .
                                                                Uri::root() .
                                                                '/media/com_jogallery/js/psw_images.js";
                                                                (function($) {
                                                                  $(document).ready(function() {
                                                                  psw_images_getimages($, "' . $sid .
                                                                      '", ' . json_encode($listfiles) . ' ,' . json_encode($options).');
                                                                  ' . $autoThumbScript . '
                                                                  init_psw($, "' . $sid . '");
                                                            })})(jQuery);',
                                                            ['position' => 'after'],
                                                            ['type' => 'module'],
                                                            $moduleDependencies,
                                                            )));
    }

    public static function outputimg($rootdir, $directory, $file, $name, $icon, $width, &$content)
    {
        $urlfilename = $file['urlfilename'];
        if ($icon == 'small') {
            $urlshortfilename = $file['urlshortfilename'];
        } else {
            $urlshortfilename = JThumbsHelper::getthumburl(
                JOGalleryHelper::joinPaths($rootdir, $directory),
                $icon,
                $file['basename']
            );
        }
        if ($width == "?") {
            $width = JParametersHelper::get('thumb_' . $icon . '_width');
        }
        $content .= "<a data-fancybox=\"" . $name . "\"  href=\"$urlfilename\">
                        <img src=\"$urlshortfilename\"/ width=\"$width\">
                     </a>";
        JOGalleryHelper::loadLibrary(array( "fancybox" => true, "jimages" => true));
        JOGalleryHelper::loadLibrary(array("inline" => 
                                               array('(function($) {
                                                        $(document).ready(function() {
                                                              initfancybox($ );
                                                          })})(jQuery);',
                                                    ['position' => 'after'],
                                                    [],
                                                    ['com_jogallery.jimages'])));
    }


// $dir is the full path sdir is the directory as parameter
    public static function outputdirs(
        $id,
        $dir,
        $directory,
        $parentlevel,
        &$content,
        $type = 'radio',
        $options = array()
    ) {
        $document = Factory::getDocument();
        $jroot = new JORootDirectory($dir, $directory, $parentlevel);
        $ret = $jroot->findDirs($dir, $directory, true);
        if (($ret > 0) || ($jroot->parentlevel >= 0)) {
            $jroot->outputdirs($type, $id, $content, $options);
        }
        return $ret;
    }

    public static function outputfiles($id, $directory, $listfiles, &$content, $options = array())
    {
        $content .= "<!-- ouputfiles " . $lightbox . "-->";
        $lightbox = $options['lightbox']?? 'fancybox';
        switch ($lightbox) {
            case 'fancybox':
                self::outputfancybox($id, $directory, $listfiles, $content, $options);
                break;
            case 'photoswipe':
                self::outputphotoswipe($id, $directory, $listfiles, $content, $options);
                break;
        }
    }

    /**
    * Function to display JOGallery
    *
    * @param $_params parameters
    */
    public static function display($_params)
    {
        $content = "";
        $startdate = $enddate = -1;
        if (is_array($_params) == false) {
            return  "errorf:" . print_r($_params, true);
        }
        $directory = $_params['dir']?? $_params['directory']?? null;
        if ($directory == null) {
            return  "errorf: missing dir/directory param" . print_r($_params, true);
        }
        if (array_key_exists('start', $_params)) {
            $start = new Date($_params['start']);
            $startdate = $start->toUnix();
        }
        if (array_key_exists('end', $_params)) {
            $end = new Date($_params['end']);
            $enddate = $end->toUnix();
        }
        $rootdir = $_params['rootdir']?? ".";
        $parent = $_params['parent']?? 0;
        $name = $_params['name']??"gallery";
        $icon = $_params['icon']?? "small";
        $width = $_params['width']?? "?";
        $title = (bool)$_params['title']?? false;
        $id = $_params['id']?? rand(1, 1024);
        $options = array();
        $options['rootdir'] = $rootdir;
        $options['media'] = $_params['media']?? "IMAGES";
        $options['lightbox'] = $_params['lightbox']?? "fancybox";
        $options['fullscreen'] = $_params['fullscreen']?? false;
        $options['page'] = $_params['page']?? -1;
        $options['site'] = Factory::getApplication()->isClient('site');
        $options['directory'] = $directory;
        $type = $_params['type']?? 'directories';
        $document = Factory::getDocument();
        if (array_key_exists('img', $_params)) {
            $listfiles = self::getFiles($rootdir, $directory, "ALL", $startdate, $enddate);
            $found = false;
            $listimages = explode(",", $_params['img']);
            foreach ($listfiles as $file) {
                if (in_array($file['basename'], $listimages)) {
                    self::outputimg($rootdir, $directory, $file, $name, $icon, $width, $content);
                    $found = true;
                }
            }
            if (!$found) {
                $content .= "image not found :" . print_r($listimages, 1) . " in " . $directory;
            }
        } else {
            //sub directories
            $sdir = html_entity_decode(JOGalleryHelper::joinPaths(JPATH_SITE, $rootdir, $directory));
            if (self::outputdirs($id, $sdir, $directory, $parent, $content, $type, $options) >= 0) {
                $listfiles = self::getFiles($rootdir, $directory, $options['media'], $startdate, $enddate);
                if ($parent != 0 && count($listfiles)) {
                    $content .= "<hr/>";
                }
                self::outputfiles($id, $directory, $listfiles, $content, $options);
            } else {
                $content = "Directory does not exist $directory";
            }
        }
        return $content;
    }

    public static function savecomments($directory, $jcomments)
    {
        $rootdir = JParametersHelper::getrootdir();
        $jogalleryfiles = JOGalleryHelper::getFiles($rootdir, $directory);
        $modif = false;
        foreach ($jcomments as $array_key => $comment) {
            $i = 0;
            foreach ($jogalleryfiles as $file) {
                if (($file['filename'] == $array_key)) {
                    if ($file['comment'] != $comment) {
                        $modif = true;
                        $jogalleryfiles[$i]['comment'] = $comment;
                    }
                    break;
                }
                $i++;
            }
        }
        if ($modif) {
            $jogallerydir = JOGalleryHelper::joinPaths(JPATH_SITE, $rootdir, $directory);
            $jogalleryfile = JOGalleryHelper::joinPaths($jogallerydir, "gallery.csv");
            JOGalleryImage::savecsv($jogalleryfile, $jogalleryfiles);
            return "savecsv ok";
        } else {
            return "no modifications";
        }
    }

    public static function deleteimage($rootdirectory, $directory, $Image, $keep, &$errors)
    {
        $filename = self::joinPaths(JPATH_ROOT, $rootdirectory, $directory, $Image);
        Log::add("deleteimage:" . $filename, Log::WARNING, 'com_jogallery');
        if (file_exists($filename)) {
            if ($keep) {
                array_push($errors, "keep " . $filename);
                Log::add("deleteimage:keep:" . $filename, Log::WARNING, 'com_jogallery');
            } else {
                unlink($filename);
                Log::add("deleteimage:delete:" . $filename, Log::WARNING, 'com_jogallery');
                array_push($errors, "success deleting " . $filename);
            }
        } else {
            array_push($errors, "file does not exist " . $filename);
            Log::add("deleteimage:dose not exist:" . $filename, Log::WARNING, 'com_jogallery');
        }
    }

    public static function deleteimages($directory, $Images, $keep, &$errors)
    {
        $rootdir = JParametersHelper::getrootdir();
        $jogalleryfiles = JOGalleryHelper::getFiles($rootdir, $directory);
        $modif = false;
        foreach ($Images as $Image) {
            Log::add("delete" . $rootdir . "/" . $directory . "/" . $Image, Log::WARNING, 'com_jogallery');
            self::deleteimage($rootdir, $directory, $Image, $keep, $errors);
            Log::add("delete end:" . $rootdir . "/" . $directory . "/" . $Image, Log::WARNING, 'com_jogallery');
            JThumbsHelper::deletethumbs($rootdir, $directory, $Image, $errors);
            Log::add("delete end thumbs:" . $rootdir . "/" . $directory . "/" . $Image, Log::WARNING, 'com_jogallery');
            $i = 0;
            $found = false;
            foreach ($jogalleryfiles as $file) {
                if ($file['basename'] == $Image) {
                    $found = true;
                    break;
                }
                $i++;
            }
            if ($found) {
                array_splice($jogalleryfiles, $i, 1);
                $modif = true;
            }
        }
        if ($modif) {
            $jogallerydir = JOGalleryHelper::joinPaths(JPATH_SITE, $rootdir, $directory);
            $jogalleryfile = JOGalleryHelper::joinPaths($jogallerydir, "gallery.csv");
            JOGalleryImage::savecsv($jogalleryfile, $jogalleryfiles);
            array_push($errors, "file saved");
        }
        return $errors;
    }
}
