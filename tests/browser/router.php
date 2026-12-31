<?php
// serves the page of the extension with "php -S", the folder of the extension is in EXT_PAGE
$folder = getenv('EXT_PAGE');
$path = parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
$files = [
	'/jquery.js' => getenv('XIGMANAS_SRC') . '/www/js/jquery.min.js',
	'/scenario.js' => __DIR__ . '/scenario.js',
	'/ext/myext/myext.js' => $folder . '/gui/ext/myext/myext.js',
	'/ext/myext/myext.css' => $folder . '/gui/ext/myext/myext.css'
];
if(isset($files[$path])):
	header('Content-Type: ' . (str_ends_with($path,'.css') ? 'text/css' : 'text/javascript'));
	readfile($files[$path]);
elseif($path === '/myext_ext.php'):
	set_include_path(__DIR__ . '/stubs');
	require $folder . '/gui/myext_ext.php';
else:
	http_response_code(404);
endif;
