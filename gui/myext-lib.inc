<?php
// what the page decides, apart so the tests can ask it without a XigmaNAS

// the buttons of the Settings tab
function myext_actions(bool $running) : array {
	return $running ? ['stop'] : ['start'];
}
