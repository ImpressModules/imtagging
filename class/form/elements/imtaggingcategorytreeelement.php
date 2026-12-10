<?php
/**
 * Creating a parent category select box
 *
 * @copyright http://smartfactory.ca The SmartFactory
 * @license http://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU General Public License (GPL)
 * @since 1.0
 * @author marcan aka Marc-André Lanciault <marcan@smartfactory.ca>
 * 
 */
if (!defined("ICMS_ROOT_PATH")) die("ICMS root path not defined");

include_once (ICMS_ROOT_PATH . "/modules/imtagging/class/form/elements/imtaggingtrayelement.php");

class ImtaggingCategoryTreeElement extends ImtaggingTrayElement {

	function __construct($object, $key) {

		// Creating Tray
		$var = $object->vars[$key];
		parent::__construct($var['form_caption'], '', $key);

		// Creating check boxes

		$itemHandler = isset($object->controls[$key]['itemHandler']) ? $object->controls[$key]['itemHandler'] : 'category';
		$module = isset($object->controls[$key]['module']) ? $object->controls[$key]['module'] : $object->handler->_moduleName;
		$userside = isset($object->controls[$key]['userside']) ? $object->controls[$key]['userside'] : false;
		$category_handler = icms_getModulehandler('category', $module);

		$category_title_field = $category_handler->identifierName;
		$criteria = new icms_db_criteria_Compo();
		$criteria->setSort("weight, " . $category_title_field);

		$categories = $category_handler->getObjects($criteria);

		include_once ICMS_ROOT_PATH . "/modules/imtagging/class/form/elements/imtaggingcategorycheckboxelement.php";
		$mytree = new icms_ipf_Tree($categories, "category_id", "category_pid");
		$options = $this->getOptionArray($mytree, $category_title_field, 0, "", $ret);

		$check_box = new ImtaggingCategoryCheckboxElement(null, $key . "[]", $object->getVar($key, 'e'), '<br />');
		$ret = array();
		$check_box->addOptionArray($options);
		$this->addElement($check_box);

		// if userside we will use a simple select box
		if (!$userside) {
			// if admin side then we will use the full blown categories control

			// on the fly new category creation
			$new_category_label = new icms_form_elements_Label(null, '<a href="#" onclick="jQuery(\'#new_category_tray\').toggle()">' . _CO_IMTAGGING_CATEGORY_ADD . '</a><br />');
			$this->addElement($new_category_label);

			// new category container
			$new_category_tray = new ImtaggingTrayElement(null, null, 'new_category_tray');

			// new category title
			$category_text = new icms_form_elements_Text(null, 'new_category_title', 40, 255);
			$new_category_tray->addElement($category_text);

			// parent select box
			$parent_cateory_select = new icms_form_elements_Select(null, 'category_pid', 0);
			$parent_options = array(
				0 => _CO_IMTAGGING_CATEGORY_CATEGORY_PID);
			if (is_array($options)) {
				foreach ($options as $k => $v) {
					$parent_options[$k] = $v;
				}
			}
			$parent_cateory_select->addOptionArray($parent_options);
			$new_category_tray->addElement($parent_cateory_select);

			// new category button
			$butt_create = new icms_form_elements_Button('', 'create_button', _CO_ICMS_CREATE, 'button');
			$butt_create->setExtra('onclick="imtaggingAddCategory();"');
			$new_category_tray->addElement($butt_create);

			$this->addElement($new_category_tray);

			// the script behind the create button: creates the category with an ajax call and
			// adds it as a ticked checkbox and as a parent option, without reloading the form
			$this->addElement(new icms_form_elements_Label(null, $this->getAddCategoryScript($key)));
		}
	}

	/**
	 * Javascript for the create button (imtaggingAddCategory)
	 *
	 * @param string $key name of the categories variable
	 * @return string
	 */
	private function getAddCategoryScript($key) {
		$url = json_encode(ICMS_URL . '/modules/imtagging/ajax_category.php');
		$token = json_encode(icms::$security->createToken(0, 'IMTAGGING_TOKEN'));
		$name = json_encode($key . '[]');
		return <<<JS
<style type="text/css">
/* one category per line: the core floats .icms_checkboxoption left, which makes a staircase */
#imtagging_categories_container .icms_checkboxoption { float: none; display: block; margin: 0 0 .15em 0; }
#imtagging_categories_container br { display: none; }
#imtagging_categories_container .icms_checkboxoption input,
#imtagging_categories_container .icms_checkboxoption label { float: none; display: inline; width: auto; }
#imtagging_categories_container .imtagging_toggle { display: inline-block; width: 1.2em; cursor: pointer; user-select: none; text-align: center; }
#imtagging_categories_container .imtagging_toggle.is_leaf { cursor: default; }
#imtagging_categories_container .icms_checkboxoption.is_root label { font-weight: bold; }
</style>
<script type="text/javascript">
var imtaggingToken = $token;

// Category rows (not the "check all" row), in tree order
function imtaggingRows() {
	var rows = [];
	document.querySelectorAll('#imtagging_categories_container .icms_checkboxoption').forEach(function (row) {
		var box = row.querySelector('input[type=checkbox]');
		if (box && box.name === $name) { rows.push(row); }
	});
	return rows;
}

// Show or hide rows: a row is hidden when one of its ancestors is collapsed
function imtaggingApply() {
	var hideBelow = null;
	imtaggingRows().forEach(function (row) {
		var depth = parseInt(row.dataset.depth, 10);
		if (hideBelow !== null && depth > hideBelow) { row.style.display = 'none'; return; }
		hideBelow = null;
		row.style.display = '';
		if (row.dataset.collapsed === '1') { hideBelow = depth; }
	});
}

// Turn the dash prefixes into indentation and add the open/close arrows
function imtaggingTree(first) {
	var rows = imtaggingRows();
	rows.forEach(function (row) {
		var label = row.querySelector('label');
		if (row.dataset.depth === undefined) {
			var dashes = label.textContent.match(/^-*/)[0].length;
			row.dataset.depth = dashes;
			label.textContent = label.textContent.substring(dashes);
			var toggle = document.createElement('span');
			toggle.className = 'imtagging_toggle';
			toggle.addEventListener('click', function () {
				if (toggle.classList.contains('is_leaf')) { return; }
				row.dataset.collapsed = row.dataset.collapsed === '1' ? '0' : '1';
				imtaggingTree(false);
			});
			row.insertBefore(toggle, row.firstChild);
		}
		row.style.paddingLeft = (row.dataset.depth * 1.6) + 'em';
		row.classList.toggle('is_root', row.dataset.depth === '0');
	});
	rows.forEach(function (row, i) {
		var toggle = row.querySelector('.imtagging_toggle');
		var hasChildren = rows[i + 1] && parseInt(rows[i + 1].dataset.depth, 10) > parseInt(row.dataset.depth, 10);
		toggle.classList.toggle('is_leaf', !hasChildren);
		if (first && hasChildren && row.dataset.collapsed === undefined) {
			// collapsed by default, unless something below it is ticked
			var open = false, depth = parseInt(row.dataset.depth, 10);
			for (var j = i + 1; j < rows.length && parseInt(rows[j].dataset.depth, 10) > depth; j++) {
				if (rows[j].querySelector('input').checked) { open = true; }
			}
			row.dataset.collapsed = open ? '0' : '1';
		}
		toggle.textContent = !hasChildren ? '' : (row.dataset.collapsed === '1' ? '▸' : '▾');
	});
	imtaggingApply();
}

function imtaggingAddCategory() {
	var tray = document.getElementById('new_category_tray');
	var title = tray.querySelector('input[name=new_category_title]');
	var parent = tray.querySelector('select[name=category_pid]');
	if (!title.value.trim()) { title.focus(); return; }
	var data = new FormData();
	data.append('new_category_title', title.value.trim());
	data.append('category_pid', parent.value);
	data.append('IMTAGGING_TOKEN_REQUEST', imtaggingToken);
	fetch($url, {method: 'POST', body: data, credentials: 'same-origin'})
		.then(function (r) { return r.json(); })
		.then(function (res) {
			imtaggingToken = res.token;
			if (!res.ok) { alert(res.error); return; }
			var rows = imtaggingRows();
			var depth = 0, anchor = null;
			if (res.pid) {
				var pbox = document.querySelector('#imtagging_categories_container input[type=checkbox][value="' + res.pid + '"]');
				if (pbox) {
					anchor = pbox.closest('.icms_checkboxoption');
					depth = parseInt(anchor.dataset.depth, 10) + 1;
					anchor.dataset.collapsed = '0';
				}
			}
			var span = document.createElement('span');
			span.className = 'icms_checkboxoption';
			var box = document.createElement('input');
			box.type = 'checkbox'; box.name = $name; box.id = $name + '_' + res.id; box.value = res.id; box.checked = true;
			var label = document.createElement('label');
			label.htmlFor = box.id; label.textContent = '-'.repeat(depth) + res.title;
			span.appendChild(box); span.appendChild(label);
			if (anchor) {
				// below the parent and everything already under it
				var last = anchor, i = rows.indexOf(anchor) + 1;
				while (i < rows.length && parseInt(rows[i].dataset.depth, 10) > depth - 1) { last = rows[i]; i++; }
				last.parentNode.insertBefore(span, last.nextSibling);
			} else {
				var group = document.querySelector('#imtagging_categories_container .grouped');
				var firstOther = group.querySelector('.icms_checkboxoption:not(:has(input[name="' + $name + '"]))');
				group.insertBefore(span, firstOther);
			}
			imtaggingTree(false);
			var option = document.createElement('option');
			option.value = res.id; option.textContent = '-'.repeat(depth) + res.title;
			parent.appendChild(option);
			title.value = '';
		})
		.catch(function () { alert('The category could not be created.'); });
}

if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', function () { imtaggingTree(true); }); }
else { imtaggingTree(true); }
</script>
JS;
	}

	/**
	 * Get options for a category select with hierarchy (recursive)
	 *
	 * @param XoopsObjectTree $tree
	 * @param string $fieldName
	 * @param int $key
	 * @param string $prefix_curr
	 * @param array $ret
	 *
	 * @return array
	 */
	function getOptionArray($tree, $fieldName, $key, $prefix_curr, &$ret) {
		if ($key > 0) {
			$value = $tree->_tree[$key]['obj']->getVar($tree->_myId);
			$ret[$key] = $prefix_curr . $tree->_tree[$key]['obj']->getVar($fieldName);
			$prefix_curr .= "-";
		}
		if (isset($tree->_tree[$key]['child']) && !empty($tree->_tree[$key]['child'])) {
			foreach ($tree->_tree[$key]['child'] as $childkey) {
				$this->getOptionArray($tree, $fieldName, $childkey, $prefix_curr, $ret);
			}
		}
		return $ret;
	}
}
