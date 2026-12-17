<?php
// Image proxy for FeedOnFeeds, to assist with hotlinking and security policy issues

require_once 'fof-main.php';

require_user();

$item_id = $_GET['item'];
if (!$item_id) {
	die("Missing item ID");
}

$url = $_GET['url'];
if (!$url) {
	die("Missing URL");
}

$item = fof_get_item(NULL, $item_id, false);
if (!$item) {
	die("couldn't get item");
}

// check that $url is actually part of item's content
if (!stristr($item['item_content'], $url)) {
	die("invalid url");
}

// fix relative URLs with $item['item_link']
$url = urljoin($item['item_link'], $url);

function dump_headers($ch, $header) {
	$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	$url = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
	if (($http_code < 300 || $http_code >= 400) && strpos($header, ':')) {
		fof_log("image $url header: $header");
		header(rtrim($header));
	}
	return strlen($header);
}

$curl = curl_init($url);
curl_setopt_array($curl, array(
	CURLOPT_REFERER => $item['item_link'],
	CURLOPT_HEADERFUNCTION => 'dump_headers',
	CURLOPT_FOLLOWLOCATION => true,
	CURLOPT_AUTOREFERER => true,
	CURLOPT_USERAGENT => $_SERVER['HTTP_USER_AGENT'],
));

curl_exec($curl);
fof_log(curl_error($curl));
curl_close($curl);
?>