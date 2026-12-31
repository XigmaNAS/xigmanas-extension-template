<?php
// new-extension.sh leaves nothing of the template behind; it removes this test too
it('becomes a new extension',function () {
	$root = dirname(__DIR__,2);
	$copy = sys_get_temp_dir() . '/template-copy-' . bin2hex(random_bytes(6));
	mkdir($copy);
	exec(sprintf('cd %s && git ls-files -z --cached --others --exclude-standard | xargs -0 -I{} cp --parents {} %s',
		escapeshellarg($root),escapeshellarg($copy)));
	exec('sh ' . escapeshellarg("$copy/new-extension.sh") . ' demo "Demo Thing" 2>&1',$output,$code);
	$left = (string)shell_exec('grep -rniE "myext|my extension" ' . escapeshellarg($copy) . '; find ' . escapeshellarg($copy) . ' -name "*myext*"');
	$broken = (string)shell_exec('cd ' . escapeshellarg($copy) . ' && { for f in demo-ext bin/* tests/freebsd.sh; do sh -n $f || echo $f; done; find . -name "*.php" -o -name "*.inc" | while read -r f; do php -l $f > /dev/null || echo $f; done; } 2>&1');
	$made = is_file("$copy/demo-ext") && is_file("$copy/gui/ext/demo/demo.js") && is_file("$copy/gui/demo_ext.php");
	exec('rm -rf ' . escapeshellarg($copy));
	expect($code)->toBe(0)
		->and($made)->toBeTrue()
		->and($left)->toBe('')
		->and($broken)->toBe('');
});
