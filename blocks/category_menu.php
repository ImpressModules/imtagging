<?php
/**
 * Category menu block: the category tree as a menu, independent of any module that uses the
 * categories. The links go to the category page of imtagging, which lists the tagged objects of
 * every module.
 *
 * Options (separated by |): maximum depth (1-3), root category id (0 = all), hide empty
 * categories (1 = yes, 0 = no).
 *
 * @package imtagging
 */
if (!defined("ICMS_ROOT_PATH")) die("ICMS root path not defined");

/**
 * Collects the categories below a parent, as a nested list: every entry holds its subcategories in 'children'.
 *
 * @param array $by_parent category objects grouped per parent id
 * @param int $parent parent id
 * @param int $depth current depth (1 = first level)
 * @param int $max_depth deepest level to show
 * @param bool $hide_empty leave out categories without tagged objects
 * @param ImtaggingCategory_linkHandler $link_handler link handler
 * @return array list of array('title', 'url', 'depth', 'count', 'children')
 */
function imtagging_category_menu_collect($by_parent, $parent, $depth, $max_depth, $hide_empty, $link_handler) {
	$list = array();
	foreach ($by_parent[$parent] ?? array() as $categoryObj) {
		$count = count($link_handler->getLinksForCategories(imtagging_getCategoryIdsWithDescendants($categoryObj->id())));
		if ($hide_empty && $count == 0) {
			continue;
		}
		$children = $depth < $max_depth
			? imtagging_category_menu_collect($by_parent, $categoryObj->id(), $depth + 1, $max_depth, $hide_empty, $link_handler)
			: array();
		$list[] = array(
			'title' => $categoryObj->getVar('category_title'),
			'url' => $categoryObj->getItemLink(true),
			'depth' => $depth,
			'count' => $count,
			'children' => $children);
	}
	return $list;
}

/**
 * Block show function
 *
 * @param array $options block options
 * @return array|bool block data, false when there is nothing to show
 */
function imtagging_category_menu_show($options) {
	include_once ICMS_MODULES_PATH . '/imtagging/include/functions.php';
	icms_loadLanguageFile('imtagging', 'common');

	$max_depth = max(1, min(3, (int) ($options[0] ?? 2)));
	$root = (int) ($options[1] ?? 0);
	$hide_empty = (int) ($options[2] ?? 1) == 1;

	$category_handler = icms_getModuleHandler('category', 'imtagging', 'imtagging');
	$link_handler = icms_getModuleHandler('category_link', 'imtagging', 'imtagging');

	$criteria = new icms_db_criteria_Compo();
	$criteria->setSort('weight');
	$criteria->setOrder('ASC');
	$by_parent = array();
	foreach ($category_handler->getObjects($criteria, true, true) as $categoryObj) {
		$by_parent[(int) $categoryObj->getVar('category_pid', 'e')][] = $categoryObj;
	}

	$menu = imtagging_category_menu_collect($by_parent, $root, 1, $max_depth, $hide_empty, $link_handler);
	if (!$menu) {
		return false;
	}
	return array('menu' => $menu);
}

/**
 * Block edit function
 *
 * @param array $options block options
 * @return string form fields
 */
function imtagging_category_menu_edit($options) {
	icms_loadLanguageFile('imtagging', 'blocks');
	$max_depth = (int) ($options[0] ?? 2);
	$root = (int) ($options[1] ?? 0);
	$hide_empty = (int) ($options[2] ?? 1);

	$form = _MB_IMTAGGING_CATEGORY_MENU_DEPTH . ' <select name="options[0]">';
	for ($i = 1; $i <= 3; $i++) {
		$form .= '<option value="' . $i . '"' . ($i == $max_depth ? ' selected="selected"' : '') . '>' . $i . '</option>';
	}
	$form .= '</select><br />';
	$form .= _MB_IMTAGGING_CATEGORY_MENU_ROOT . ' <input type="text" name="options[1]" size="5" value="' . $root . '" /><br />';
	$form .= _MB_IMTAGGING_CATEGORY_MENU_HIDE_EMPTY . ' <input type="radio" name="options[2]" value="1"' . ($hide_empty == 1 ? ' checked="checked"' : '')
		. ' /> ' . _YES . ' <input type="radio" name="options[2]" value="0"' . ($hide_empty == 1 ? '' : ' checked="checked"') . ' /> ' . _NO;
	return $form;
}
