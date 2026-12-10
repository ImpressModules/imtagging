<?php
/**
 * Admin page to clear the cache of tagged item details
 *
 * @package imtagging
 */
include_once "admin_header.php";

if (isset($_POST['op']) && $_POST['op'] == 'clear') {
	if (!icms::$security->check()) {
		redirect_header('clear_cache.php', 3, implode('<br />', icms::$security->getErrors()));
	}
	imtagging_clear_cache();
	redirect_header('clear_cache.php', 2, _AM_IMTAGGING_CACHE_CLEARED);
}

icms_cp_header();
echo '<p>' . _AM_IMTAGGING_CLEAR_CACHE_INFO . '</p>';
echo '<form action="clear_cache.php" method="post">'
	. icms::$security->getTokenHTML()
	. '<input type="hidden" name="op" value="clear" />'
	. '<input type="submit" class="formButton" value="' . _AM_IMTAGGING_CLEAR_CACHE . '" /></form>';
icms_cp_footer();
