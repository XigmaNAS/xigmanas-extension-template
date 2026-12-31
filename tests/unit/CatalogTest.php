<?php
// what the store needs to list the extension: catalog.json and icon.svg
it('has its entry for the catalog of the store',function () {
	$root = dirname(__DIR__,2);
	$entry = json_decode(file_get_contents($root . '/catalog.json'),true);
	expect($entry)->toBeArray()
		->toHaveKeys(['id','name','channel','version','category','description','command','url','tested'])
		->and($entry['category'])->toBeIn(['media','backup','virtualization','network','system','tools'])
		->and($entry['channel'])->toBeIn(['release','beta','alpha','commercial'])
		->and($entry['tested'])->not->toBeEmpty()
		->and($entry['command'])->toContain('cd ' . $entry['id'])->not->toContain('--no-verify')
		->and(is_file($root . '/icon.svg'))->toBeTrue();
});
