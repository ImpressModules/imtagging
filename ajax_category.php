<?php
/**
 * Creates a category on the fly from the category tree form control (administrators only).
 * Expects POST: new_category_title, category_pid and the IMTAGGING_TOKEN_REQUEST token.
 * Answers JSON: {ok, id, title, pid, token} or {ok:false, error, token}.
 *
 * @package imtagging
 */
include_once "../../mainfile.php";

header('Content-Type: application/json; charset=utf-8');

function imtagging_json($data) {
	$data['token'] = icms::$security->createToken(0, 'IMTAGGING_TOKEN');
	echo json_encode($data);
	exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_object(icms::$user) || !icms::$user->isAdmin()) {
	http_response_code(403);
	imtagging_json(['ok' => false, 'error' => 'Not allowed']);
}
if (!icms::$security->check(true, false, 'IMTAGGING_TOKEN')) {
	http_response_code(403);
	imtagging_json(['ok' => false, 'error' => 'Security token expired, please try again']);
}

$title = trim(isset($_POST['new_category_title']) ? (string)$_POST['new_category_title'] : '');
$pid = isset($_POST['category_pid']) ? (int)$_POST['category_pid'] : 0;
if ($title === '') {
	imtagging_json(['ok' => false, 'error' => 'Title is empty']);
}

$handler = icms_getModuleHandler('category', 'imtagging', 'imtagging');
if ($pid) {
	$parent = $handler->get($pid);
	if (!$parent || $parent->isNew()) {
		imtagging_json(['ok' => false, 'error' => 'Unknown parent category']);
	}
}
$obj = $handler->create();
$obj->setVar('category_title', $title);
$obj->setVar('category_pid', $pid);
if (!$handler->insert($obj, true)) {
	imtagging_json(['ok' => false, 'error' => trim(strip_tags($obj->getHtmlErrors()))]);
}
imtagging_json(['ok' => true, 'id' => (int)$obj->getVar('category_id', 'e'),
	'title' => $obj->getVar('category_title', 'e'), 'pid' => $pid]);
