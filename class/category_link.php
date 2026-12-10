<?php
/**
 * Classes responsible for managing imTagging category_link link objects
 *
 * @copyright http://smartfactory.ca The SmartFactory
 * @license http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @since 1.0
 * @author marcan aka Marc-André Lanciault <marcan@smartfactory.ca>
 * 
 */
if (!defined("ICMS_ROOT_PATH")) die("ICMS root path not defined");

class ImtaggingCategory_link extends icms_ipf_Object {

	/**
	 * Constructor
	 *
	 * @param object $handler ImtaggingCategory_linkHandler object
	 */
	public function __construct(&$handler) {
		global $icmsConfig;

		parent::__construct($handler);

		$this->quickInitVar('category_link_id', XOBJ_DTYPE_INT, true);
		$this->quickInitVar('category_link_cid', XOBJ_DTYPE_INT, false);
		$this->quickInitVar('category_link_mid', XOBJ_DTYPE_INT, false);
		$this->quickInitVar('category_link_item', XOBJ_DTYPE_TXTBOX);
		$this->quickInitVar('category_link_iid', XOBJ_DTYPE_INT);

		$this->setControl('category_link_cid', array(
			'name' => 'categorytree',
			'itemHandler' => 'category',
			'module' => 'imtagging'));

		$this->setControl('category_link_mid', array(
			'name' => 'module',
			'onSelect' => 'submit'));
		$this->setControl('category_link_item', array(
			'name' => 'item',
			'onSelect' => 'submit'));
		$this->setControl('category_link_iid', 'itemid');
	}

	/**
	 * Overriding the IcmsPersistableObject::getVar method to assign a custom method on some
	 * specific fields to handle the value before returning it
	 *
	 * @param str $key key of the field
	 * @param str $format format that is requested
	 * @return mixed value of the field that is requested
	 */
	function getVar($key, $format = 's') {
		if ($format == 's' && in_array($key, array(
			'category_link_cid',
			'category_link_mid',
			'category_link_iid'))) {
			return call_user_func(array(
				$this,
				$key));
		}
		return parent::getVar($key, $format);
	}

	function category_link_cid() {
		$icms_persistable_registry = icms_ipf_registry_Handler::getInstance();
		$ret = $this->getVar('category_link_cid', 'e');
		$obj = $icms_persistable_registry->getSingleObject('category', $ret, 'imtagging');

		if ($obj && !$obj->isNew()) {
			if (defined('XOOPS_CPFUNC_LOADED')) {
				$ret = $obj->getAdminViewItemLink();
			} else {
				$ret = $obj->getItemLink();
			}
		} else {
			return '';
		}
	}

	function category_link_mid() {
		$mid = $this->getVar('category_link_mid', 'e');
		$moduleObj = $this->getCategory_linkModule();
		if ($moduleObj) {
			return '<a href="' . ICMS_MODULES_URL . '/' . $moduleObj->getVar('dirname') . '/">' . $moduleObj->getVar('name') . '</a>';
		} else {
			return '';
		}
	}

	function getCategory_linkModule() {
		$module_handler = icms::handler('icms_module');
		return $module_handler->get($this->getVar('category_link_mid', 'e'));
	}

	function category_link_iid() {
		$iid = $this->getVar('category_link_iid', 'e');
		$moduleObj = $this->getCategory_linkModule();
		$category_link_module_handler = icms_getModulehandler($this->getVar('category_link_item'), $moduleObj->getVar('dirname'));
		$category_link_object = $category_link_module_handler->get($iid);
		if ($category_link_object && !$category_link_object->isNew()) {
			return $category_link_object->getItemLink();
		} else {
			return '';
		}
	}
}

class ImtaggingCategory_linkHandler extends icms_ipf_Handler {

	/**
	 * Constructor
	 */
	public function __construct(&$db) {
		parent::__construct($db, 'category_link', 'category_link_id', 'category_link_iid', '', 'imtagging');
	}

	/**
	 * retrieve category_ids for an object
	 *
	 * @param int $iid id of the related object
	 * @param object IcmsPersistableHandler
	 * @return array array of category_ids
	 */
	function getCategoriesForObject($iid, &$handler) {
		$moduleObj = icms_getModuleInfo($handler->_moduleName);

		$criteria = new icms_db_criteria_Compo();
		$criteria->add(new icms_db_criteria_Item('category_link_mid', $moduleObj->getVar("mid")));
		$criteria->add(new icms_db_criteria_Item('category_link_item', $handler->_itemname));
		$criteria->add(new icms_db_criteria_Item('category_link_iid', $iid));
		$sql = 'SELECT category_link_cid FROM ' . $this->table;
		$rows = $this->query($sql, $criteria);
		$ret = array();
		foreach ($rows as $row) {
			$ret[] = $row['category_link_cid'];
		}
		return $ret;
	}

	/**
	 * retrieve categories that are linked to an array of object ids
	 *
	 * @param array $iids array of object ids
	 * @param object $handler IcmsPersistableHandler
	 * @return array array of ImtaggingCategory objects
	 */
	function getCategoriesFromObjectIds($iids, &$handler) {
		$moduleObj = icms_getModuleInfo($handler->_moduleName);
		$criteria = new icms_db_criteria_Compo();
		$criteria->add(new icms_db_criteria_Item('category_link_mid', $moduleObj->getVar("mid")));
		$criteria->add(new icms_db_criteria_Item('category_link_item', $handler->_itemname));
		$criteria->add(new icms_db_criteria_Item('category_link_iid', '(' . implode(', ', $iids) . ')', 'IN'));

		$sql = 'SELECT category_link_cid, category_link_iid FROM ' . $this->table;
		$rows = $this->query($sql, $criteria);

		$category_ids = array();
		$iids_by_cid = array();
		foreach ($rows as $row) {
			$iids_by_cid[$row['category_link_cid']][] = $row['category_link_iid'];
		}

		$imtagging_category_handler = icms_getModulehandler('category', 'imtagging');
		$criteria = new icms_db_criteria_Compo();
		$criteria->add(new icms_db_criteria_Item('category_id', '(' . implode(', ', array_keys($iids_by_cid)) . ')', 'IN'));
		$ret = $imtagging_category_handler->getObjects($criteria);

		// add iids to each categoryObj
		foreach ($ret as $categoryObj) {
			$categoryObj->items[$handler->_moduleName][$handler->_itemname] = $iids_by_cid[$categoryObj->id()];
		}
		return $ret;
	}

	function getItemidsForCategory($cid, &$handler = false) {
		$moduleObj = icms_getModuleInfo($handler->_moduleName);

		$criteria = new icms_db_criteria_Compo();
		$criteria->add(new icms_db_criteria_Item('category_link_mid', $moduleObj->getVar('mid')));
		$criteria->add(new icms_db_criteria_Item('category_link_item', $handler->_itemname));
		$criteria->add(new icms_db_criteria_Item('category_link_cid', $cid));
		$sql = 'SELECT category_link_iid FROM ' . $this->table;
		$rows = $this->query($sql, $criteria);
		$ret = array();
		foreach ($rows as $row) {
			$ret[] = $row['category_link_iid'];
		}
		return $ret;
	}

	/**
	 * Retrieve every object linked to one of the given categories, whichever module manages it.
	 *
	 * @param array $cids category ids (use imtagging_getCategoryIdsWithDescendants() to include children)
	 * @return array rows with the keys mid, item and iid (each object once)
	 */
	function getLinksForCategories($cids) {
		$cids = array_values(array_filter(array_map('intval', (array) $cids)));
		if (!$cids) {
			return array();
		}
		// Prepared statement with a fixed text: the ids are bound as one list, nothing is concatenated
		// into the SQL except the table name (identifiers cannot be bound)
		$sql = "SELECT DISTINCT category_link_mid AS mid, category_link_item AS item, category_link_iid AS iid
			FROM {$this->table} WHERE FIND_IN_SET(category_link_cid, :cids)";
		if (icms::$db instanceof PDO) {
			$statement = icms::$db->prepare($sql);
			$statement->execute(array('cids' => implode(',', $cids)));
			return $statement->fetchAll(PDO::FETCH_ASSOC);
		}

		// Legacy (non-PDO) database driver: ids are integers, so the criteria are safe
		$criteria = new icms_db_criteria_Item('category_link_cid', '(' . implode(', ', $cids) . ')', 'IN');
		$rows = $this->query('SELECT DISTINCT category_link_mid AS mid, category_link_item AS item, category_link_iid AS iid FROM ' . $this->table, $criteria);
		return is_array($rows) ? $rows : array();
	}

	function deleteAllForObject(&$obj) {
		/**
		 *
		 * @todo: add $moduleObj as a static var
		 */
		$moduleObj = icms_getModuleInfo($obj->handler->_moduleName);
		$mid = $moduleObj->getVar("mid");

		// the object changed: its cached details (title, URL) may be outdated too
		include_once ICMS_MODULES_PATH . '/imtagging/include/functions.php';
		imtagging_clear_cache($obj->handler->_moduleName, $obj->handler->_itemname);

		$criteria = new icms_db_criteria_Compo();
		$criteria->add(new icms_db_criteria_Item('category_link_mid', $mid));
		$criteria->add(new icms_db_criteria_Item('category_link_item', $obj->handler->_itemname));
		$criteria->add(new icms_db_criteria_Item('category_link_iid', $obj->id()));

		$this->deleteAll($criteria);
	}

	function storeCategoriesForObject(&$obj, $category_var = 'categories') {
		/**
		 *
		 * @todo: check if categories have changed and if so don't do anything
		 */

		// delete all current categories linked to this object
		$this->deleteAllForObject($obj);

		$moduleObj = icms_getModuleInfo($obj->handler->_moduleName);

		$category_array = $obj->getVar($category_var);

		if (is_array($category_array)) {
			foreach ($category_array as $category) {
				$category_linkObj = $this->create();
				$category_linkObj->setVar('category_link_mid', $moduleObj->getVar("mid"));
				$category_linkObj->setVar('category_link_item', $obj->handler->_itemname);
				$category_linkObj->setVar('category_link_iid', $obj->id());
				$category_linkObj->setVar('category_link_cid', $category);
				$this->insert($category_linkObj);
			}
		}
	}
}
