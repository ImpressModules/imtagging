<?php
/**
 * Common functions used by the module
 *
 * @copyright http://smartfactory.ca The SmartFactory
 * @license http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @since 1.0
 * @author marcan aka Marc-André Lanciault <marcan@smartfactory.ca>
 * 
 */
if (!defined("ICMS_ROOT_PATH")) die("ICMS root path not defined");

/**
 * Get module admion link
 *
 * @todo to be move in icms core
 *      
 * @param string $moduleName dirname of the moodule
 * @return string URL of the admin side of the module
 */
function imtagging_getModuleAdminLink($moduleName = 'imtagging') {
	return icms_getModuleAdminLink($moduleName);
}

/**
 * Get URL of previous page
 *
 * @todo to be moved in ImpressCMS 1.2 core
 *      
 * @param string $default default page if previous page is not found
 * @return string previous page URL
 */
function imtagging_getPreviousPage($default = false) {
	return icms_getPreviousPage($default);
}

/**
 * Get month name by its ID
 *
 * @todo to be moved in ImpressCMS 1.2 core
 *      
 * @param int $month_id ID of the month
 * @return string month name
 */
function imtagging_getMonthNameById($month_id) {
	return Icms_getMonthNameById($month_id);
}


/**
 * Returns the given category id and the ids of all its descendants.
 *
 * @param int $category_id category id
 * @return array category ids
 */
function imtagging_getCategoryIdsWithDescendants($category_id) {
	static $children = null;
	if ($children === null) {
		$children = array();
		$handler = icms_getModuleHandler('category', 'imtagging', 'imtagging');
		foreach ($handler->getObjects(null, true, true) as $categoryObj) {
			$children[(int) $categoryObj->getVar('category_pid', 'e')][] = (int) $categoryObj->getVar('category_id', 'e');
		}
	}
	$ids = array();
	$todo = array((int) $category_id);
	while ($todo) {
		$id = array_shift($todo);
		if (in_array($id, $ids, true)) {
			continue;
		}
		$ids[] = $id;
		if (!empty($children[$id])) {
			$todo = array_merge($todo, $children[$id]);
		}
	}
	return $ids;
}

/**
 * Turns category link rows (mid, item, iid) into displayable objects, grouped per module.
 *
 * Works for objects of any module that uses IPF handlers: the object is loaded through the
 * handler of its module, only visible objects are kept, and the title and URL are taken from the
 * object itself.
 *
 * @param array $rows rows as returned by ImtaggingCategory_linkHandler::getLinksForCategories()
 * @return array dirname => array('name' => module name, 'items' => array of array('title', 'url'))
 */
function imtagging_resolve_links($rows) {
	$by_item = array();
	foreach ($rows as $row) {
		$by_item[(int) $row['mid']][$row['item']][] = (int) $row['iid'];
	}

	$result = array();
	foreach ($by_item as $mid => $items) {
		$module = icms::handler('icms_module')->get($mid);
		if (!is_object($module) || !$module->getVar('isactive')) {
			continue;
		}
		$dirname = $module->getVar('dirname');
		foreach ($items as $item => $iids) {
			$details = imtagging_fetch_item_details($dirname, $item, $iids);
			foreach ($details as $detail) {
				if ($detail['visible']) {
					$result[$dirname]['name'] = $module->getVar('name');
					$result[$dirname]['items'][] = array('title' => $detail['title'], 'url' => $detail['url']);
				}
			}
		}
	}
	return $result;
}

/**
 * Loads title, URL and visibility of objects of one module/item through the module's own handler
 * (no caching; see imtagging_fetch_item_details()).
 *
 * @param string $dirname module directory name
 * @param string $item item (object) name, for example "publication"
 * @param array $iids object ids
 * @return array iid => array('title', 'url', 'visible')
 */
function imtagging_fetch_item_details_uncached($dirname, $item, $iids) {
	$details = array();
	foreach ($iids as $iid) {
		$details[$iid] = array('title' => '', 'url' => '', 'visible' => false);
	}
	try {
		// optional = true: an item without a handler is skipped instead of stopping the page
		$handler = icms_getModuleHandler($item, $dirname, $dirname, true);
		if (!is_object($handler)) {
			$handler = icms_getModuleHandler($item, $dirname, null, true);
		}
		if (!is_object($handler) || empty($handler->keyName)) {
			return $details;
		}
		$criteria = new icms_db_criteria_Item($handler->keyName, '(' . implode(', ', array_map('intval', $iids)) . ')', 'IN');
		$objects = $handler->getObjects($criteria, true, true);
	} catch (Throwable $e) {
		return $details;
	}
	foreach ($objects as $id => $obj) {
		if (isset($obj->vars['online_status']) && (int) $obj->getVar('online_status', 'e') !== 1) {
			continue;
		}
		$title = $handler->identifierName ? $obj->getVar($handler->identifierName, 's') : '';
		$details[$id] = array(
			'title' => trim(strip_tags((string) $title)),
			'url' => (string) $obj->getItemLink(true),
			'visible' => true);
	}
	return $details;
}

/**
 * Cache time (seconds) for the object details of a module.
 *
 * Follows the cache time the module itself uses (Preferences > System > Module cache). Modules
 * without a cache of their own can get one through the imtagging preferences: "cache_override"
 * (one "dirname=seconds" per line) or "cache_default" for every other module. 0 = no caching.
 *
 * @param string $dirname module directory name
 * @return int seconds
 */
function imtagging_cache_ttl($dirname) {
	global $icmsConfig;
	$module = icms::handler('icms_module')->getByDirname($dirname);
	if (is_object($module) && !empty($icmsConfig['module_cache'][$module->getVar('mid')])) {
		$ttl = (int) $icmsConfig['module_cache'][$module->getVar('mid')];
		if ($ttl > 0) {
			return $ttl;
		}
	}
	$config = icms_getModuleConfig('imtagging');
	if (!is_array($config)) {
		return 0;
	}
	foreach (preg_split('/\R/', (string) ($config['cache_override'] ?? '')) as $line) {
		$parts = explode('=', $line, 2);
		if (count($parts) == 2 && trim($parts[0]) === $dirname && (int) trim($parts[1]) > 0) {
			return (int) trim($parts[1]);
		}
	}
	return max(0, (int) ($config['cache_default'] ?? 0));
}

/**
 * Directory that holds the cached object details.
 *
 * @return string path
 */
function imtagging_cache_dir() {
	return ICMS_CACHE_PATH . '/imtagging';
}

/**
 * Cache file for one module/item and the groups of the current visitor (visibility depends on them).
 *
 * @param string $dirname module directory name
 * @param string $item item name
 * @return string path
 */
function imtagging_cache_file($dirname, $item) {
	$groups = is_object(icms::$user) ? icms::$user->getGroups() : array(ICMS_GROUP_ANONYMOUS);
	sort($groups);
	return imtagging_cache_dir() . '/' . preg_replace('/[^a-z0-9_]/i', '', $dirname) . '__'
		. preg_replace('/[^a-z0-9_]/i', '', $item) . '__' . md5(implode(',', $groups)) . '.json';
}

/**
 * Title, URL and visibility of objects of one module/item, cached for the cache time of that module.
 *
 * Only the object details are cached (not which objects carry a category), so tag changes show
 * immediately and details can be at most one cache time old. Missing or expired objects are loaded
 * in one query through the handler of the module.
 *
 * @param string $dirname module directory name
 * @param string $item item name
 * @param array $iids object ids
 * @return array iid => array('title', 'url', 'visible')
 */
function imtagging_fetch_item_details($dirname, $item, $iids) {
	$ttl = imtagging_cache_ttl($dirname);
	if ($ttl <= 0) {
		return imtagging_fetch_item_details_uncached($dirname, $item, $iids);
	}

	$file = imtagging_cache_file($dirname, $item);
	$now = time();
	$cached = array();
	if (is_file($file)) {
		$data = json_decode((string) file_get_contents($file), true);
		$cached = is_array($data) ? $data : array();
	}

	$details = array();
	$missing = array();
	foreach ($iids as $iid) {
		if (isset($cached[$iid]) && ($now - (int) $cached[$iid]['at']) < $ttl) {
			$details[$iid] = $cached[$iid];
		} else {
			$missing[] = $iid;
		}
	}

	if ($missing) {
		foreach (imtagging_fetch_item_details_uncached($dirname, $item, $missing) as $iid => $detail) {
			$detail['at'] = $now;
			$details[$iid] = $detail;
			$cached[$iid] = $detail;
		}
		foreach ($cached as $iid => $detail) {
			if (($now - (int) $detail['at']) >= $ttl) {
				unset($cached[$iid]);
			}
		}
		if (!is_dir(imtagging_cache_dir())) {
			@mkdir(imtagging_cache_dir(), 0755, true);
		}
		@file_put_contents($file, json_encode($cached), LOCK_EX);
	}
	return $details;
}

/**
 * Removes cached object details.
 *
 * @param string|null $dirname only this module (null = everything)
 * @param string|null $item only this item of the module
 */
function imtagging_clear_cache($dirname = null, $item = null) {
	$prefix = '';
	if ($dirname !== null) {
		$prefix = preg_replace('/[^a-z0-9_]/i', '', $dirname) . '__';
		if ($item !== null) {
			$prefix .= preg_replace('/[^a-z0-9_]/i', '', $item) . '__';
		}
	}
	foreach ((array) glob(imtagging_cache_dir() . '/' . $prefix . '*.json') as $file) {
		@unlink($file);
	}
}
