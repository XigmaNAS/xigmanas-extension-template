<?php
// the page of the extension in a browser without window: a false XigmaNAS.
// Needs XIGMANAS_SRC (jQuery comes from it) and Chrome or Chromium
function chrome() : ?string {
	foreach([getenv('CHROME'),'google-chrome','chromium','chromium-browser'] as $name):
		if($name && ($path = trim((string)shell_exec('command -v ' . escapeshellarg($name))))):
			return $path;
		endif;
	endforeach;
	return null;
}

// an extension in a folder of its own, its script only answers
function falseExtension(string $folder) : void {
	$root = dirname(__DIR__,2);
	mkdir($folder,0700,true);
	exec('cp -R ' . escapeshellarg("$root/gui") . ' ' . escapeshellarg("$root/version") . ' ' . escapeshellarg($folder));
	file_put_contents("$folder/myext-ext","#!/bin/sh\n[ \"\$1\" = version ] && echo '1.0.0 1.2.0'\n");
}

// opens the page, lets the scenario use it and gives back what it saw
function usePage() : array {
	$folder = sys_get_temp_dir() . '/myext-page-' . bin2hex(random_bytes(6));
	falseExtension($folder);
	$socket = stream_socket_server('tcp://127.0.0.1:0');
	$port = (int)substr(strrchr(stream_socket_get_name($socket,false),':'),1);
	fclose($socket);
	$server = proc_open([PHP_BINARY,'-d','auto_prepend_file=','-S',"127.0.0.1:$port",__DIR__ . '/router.php'],
		[1 => ['file',"$folder/server.log",'w'],2 => ['file',"$folder/server.log",'a']],$pipes,null,
		['EXT_PAGE' => $folder,'XIGMANAS_SRC' => getenv('XIGMANAS_SRC'),'PATH' => getenv('PATH')]);
	usleep(700000);
	try {
		$options = getenv('CI') ? '--no-sandbox ' : '';
		$dom = (string)shell_exec(sprintf('timeout 90 %s --headless=new --disable-gpu --no-first-run %s--window-size=1200,800 --user-data-dir=%s --virtual-time-budget=40000 --dump-dom %s 2>/dev/null',
			escapeshellarg(chrome()),$options,escapeshellarg("$folder/profile"),escapeshellarg("http://127.0.0.1:$port/myext_ext.php?test=1")));
	} finally {
		proc_terminate($server);
		proc_close($server);
		exec('rm -rf ' . escapeshellarg($folder));
	}
	preg_match('#<pre id="seen">([^<]*)</pre>#',$dom,$found);
	return isset($found[1]) ? json_decode(base64_decode($found[1]),true) : ['error' => 'the scenario did not end: ' . substr(strip_tags($dom),0,300)];
}

it('works in a browser',function () {
	$seen = usePage();
	expect($seen['error'] ?? '')->toBe('')
		->and($seen['tab_at_start'])->toBe('settings')
		->and($seen['tab_clicked'])->toBe('maintenance')
		->and($seen['version'])->toBe('1.0.0, version 1.2.0 is available: use Update')
		->and($seen['never_reloaded'])->toBeTrue();
})->skip(!getenv('CI') && (chrome() === null || !getenv('XIGMANAS_SRC')),'needs Chrome and XIGMANAS_SRC');
