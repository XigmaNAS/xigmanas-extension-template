<?php
require_once __DIR__ . '/../../gui/myext-lib.inc';

it('offers to stop what runs and to start what does not',function () {
	expect(myext_actions(true))->toBe(['stop'])
		->and(myext_actions(false))->toBe(['start']);
});
