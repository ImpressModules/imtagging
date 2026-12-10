<?php
/**
 * Category page: lists the subcategories of a category and every object tagged with it (or with
 * one of its subcategories), grouped per module that manages the object.
 *
 * Without category_id the root categories are listed.
 *
 * @package imtagging
 */
include_once 'header.php';

$xoopsOption['template_main'] = 'imtagging_category.html';
include_once ICMS_ROOT_PATH . '/header.php';

$imtagging_category_handler = icms_getModuleHandler('category', 'imtagging', 'imtagging');
$imtagging_link_handler = icms_getModuleHandler('category_link', 'imtagging', 'imtagging');

$clean_category_id = isset($_GET['category_id']) ? (int) $_GET['category_id'] : 0;
$clean_start = isset($_GET['start']) ? max(0, (int) $_GET['start']) : 0;
$per_page = 50;

$categoryObj = $clean_category_id ? $imtagging_category_handler->get($clean_category_id) : false;
if ($clean_category_id && (!$categoryObj || $categoryObj->isNew())) {
	redirect_header(IMTAGGING_URL . 'category.php', 3, _NOPERM);
	exit;
}

// Subcategories (the roots when no category is selected), each with the number of tagged objects
$criteria = new icms_db_criteria_Compo();
$criteria->add(new icms_db_criteria_Item('category_pid', $clean_category_id));
$criteria->setSort('weight');
$criteria->setOrder('ASC');
$children = array();
foreach ($imtagging_category_handler->getObjects($criteria, true, true) as $child) {
	$ids = imtagging_getCategoryIdsWithDescendants($child->id());
	$children[] = array(
		'title' => $child->getVar('category_title'),
		'url' => $child->getItemLink(true),
		'count' => count($imtagging_link_handler->getLinksForCategories($ids)));
}
$icmsTpl->assign('imtagging_subcategories', $children);

// Path (parents up to the root)
$path = array();
$node = $categoryObj;
while ($node && !$node->isNew()) {
	array_unshift($path, '<a href="' . $node->getItemLink(true) . '">' . $node->getVar('category_title') . '</a>');
	$parent = (int) $node->getVar('category_pid', 'e');
	$node = $parent ? $imtagging_category_handler->get($parent) : false;
}

if ($categoryObj) {
	$icmsTpl->assign('imtagging_category_title', $categoryObj->getVar('category_title'));
	$icmsTpl->assign('imtagging_category_description', $categoryObj->getVar('category_description'));

	$rows = $imtagging_link_handler->getLinksForCategories(imtagging_getCategoryIdsWithDescendants($categoryObj->id()));
	usort($rows, function ($a, $b) {
		return [$a['mid'], $a['item'], $a['iid']] <=> [$b['mid'], $b['item'], $b['iid']];
	});
	$total = count($rows);
	$icmsTpl->assign('imtagging_groups', array_values(imtagging_resolve_links(array_slice($rows, $clean_start, $per_page))));
	if ($total > $per_page) {
		$pagenav = new icms_view_PageNav($total, $per_page, $clean_start, 'start', 'category_id=' . $categoryObj->id());
		$icmsTpl->assign('navbar', $pagenav->renderNav());
	}
	$xoTheme->addMeta('meta', 'description', $categoryObj->getVar('meta_description'));
} else {
	$icmsTpl->assign('imtagging_category_title', _CO_IMTAGGING_CATEGORIES);
}

$icmsTpl->assign('imtagging_module_home', icms_getModuleName(true, true));
$icmsTpl->assign('imtagging_category_path', implode(' &gt; ', $path));

include_once 'footer.php';
