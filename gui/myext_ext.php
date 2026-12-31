<?php
require_once 'autoload.php';
require_once 'auth.inc';
require_once 'guiconfig.inc';
require_once __DIR__ . '/myext-lib.inc';

use common\session;

$folder = dirname(__DIR__);
$script = $folder . '/myext-ext';
// the folder where "myext-ext upgrade" tells how far it is
$upgrade = '/var/run/myext-ext-upgrade';
$repository = 'https://github.com/rucko24/xigmanas-myext-extension';
$labels = ['start' => 'Start service','stop' => 'Stop service'];
$run = fn(string $arguments) : string => '/bin/sh ' . escapeshellarg($script) . ' ' . $arguments;
$log = function() : string {
	$text = (string)shell_exec('/usr/bin/tail -n 500 /var/log/myext.log 2>/dev/null');
	return $text === '' ? 'The log is empty.' : $text;
};

// answers a button of the maintenance tab and ends, auth.inc has checked the request
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['maintenance'])):
	header('Content-Type: application/json');
	header('Cache-Control: no-store');
	if(!session::is_admin()):
		http_response_code(403);
		exit;
	endif;
//	run it on its own, after the answer has been sent
	$detach = function(string $command) : void {
		exec(sprintf('/usr/sbin/daemon -f /bin/sh -c %s < /dev/null > /dev/null 2>&1',escapeshellarg('sleep 1; ' . $command)));
	};
	$reply = [];
	switch($_POST['maintenance']):
		case 'uninstall':
			$detach($run(isset($_POST['delete_folder']) ? 'remove --delete-folder' : 'remove'));
			break;
		case 'upgrade':
			if(trim((string)@file_get_contents($upgrade . '/state')) !== 'running' || time() - (int)@filemtime($upgrade . '/log') > 120):
				@mkdir($upgrade);
				file_put_contents($upgrade . '/state',"running\n");
				file_put_contents($upgrade . '/log','');
				$detach($run('upgrade'));
			endif;
			break;
		case 'version':
			$part = explode(' ',(string)exec($run('version')));
			$reply = ['used' => $part[0] ?: '-','offered' => $part[1] ?? '-'];
			break;
		case 'status':
			$reply = ['state' => trim((string)@file_get_contents($upgrade . '/state')),'log' => (string)@file_get_contents($upgrade . '/log')];
			break;
	endswitch;
	echo json_encode($reply,JSON_INVALID_UTF8_SUBSTITUTE);
	exit;
endif;
// the Log tab follows the file
if(isset($_GET['refresh'])):
	header('Content-Type: application/json');
	header('Cache-Control: no-store');
	echo json_encode(session::is_admin() ? ['log' => $log()] : [],JSON_INVALID_UTF8_SUBSTITUTE);
	exit;
endif;
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'],$labels[$_POST['action']]) && session::is_admin()):
	mwexec($run($_POST['action']));
	header('Location: myext_ext.php',true,303);
	exit;
endif;

$running = mwexec('/bin/pgrep -F /var/run/myext-ext.pid') === 0;
$version = trim((string)@file_get_contents($folder . '/version'));
$h = fn(string $text) : string => htmlspecialchars($text,ENT_QUOTES);
$texts = [
	'checking' => 'Checking...',
	'unknown' => '%s, could not ask GitHub for the newest one',
	'current' => '%s, up to date',
	'newer' => '%s, version %s is available: use Update',
	'starting' => 'Starting...',
	'silent' => 'No answer from the server, load the page again.',
	'confirm' => 'Uninstall My Extension?',
	'removing' => 'My Extension is being removed. In a few seconds the start page opens.'
];
$pgtitle = [gettext('Extensions'),'My Extension'];
include 'fbegin.inc';
?>
<link href="/ext/myext/myext.css?v=<?=(int)@filemtime(__DIR__ . '/ext/myext/myext.css');?>" rel="stylesheet" type="text/css">
<table id="area_navigator"><tbody><tr><td class="tabnavtbl"><ul id="tabnav">
<?php foreach(['settings' => 'Settings','log' => 'Log','maintenance' => 'Maintenance'] as $tab => $title):?>
	<li class="<?=$tab === 'settings' ? 'tabact' : 'tabinact';?>"><a href="#<?=$tab;?>"><span><?=$title;?></span></a></li>
<?php endforeach;?>
</ul></td></tr></tbody></table>
<form action="myext_ext.php" method="post" name="iform" id="iform" class="pagecontent"><div class="area_data_top"></div><div id="area_data_frame">

<div data-myext-tab="settings">
	<table class="area_data_settings">
		<colgroup><col class="area_data_settings_col_tag"><col class="area_data_settings_col_data"></colgroup>
		<thead><?php html_titleline2('My Extension',2);?></thead>
		<tbody>
			<tr><td class="celltag">Service</td><td class="celldata" id="myext_service"><?=$running ? 'Running' : 'Stopped';?></td></tr>
		</tbody>
	</table>
	<div id="submit">
<?php foreach(myext_actions($running) as $action):?>
		<button type="submit" class="formbtn" name="action" value="<?=$action;?>"><?=$labels[$action];?></button>
<?php endforeach;?>
	</div>
</div>

<div data-myext-tab="log" hidden="hidden">
	<table class="area_data_settings">
		<thead><?php html_titleline2('Log',1);?></thead>
		<tbody><tr><td class="celldata"><pre class="myext-box" id="myext_log"><?=session::is_admin() ? $h($log()) : '';?></pre></td></tr></tbody>
	</table>
</div>

<div data-myext-tab="maintenance" hidden="hidden">
	<table class="area_data_settings">
		<colgroup><col class="area_data_settings_col_tag"><col class="area_data_settings_col_data"></colgroup>
		<thead><?php html_titleline2('My Extension extension',2);?></thead>
		<tbody>
			<tr><td class="celltag">Version</td><td class="celldata" id="myext_version"><?=$h($version);?></td></tr>
			<tr><td class="celltag">Folder</td><td class="celldata"><?=$h($folder);?></td></tr>
			<tr><td class="celltag">Service Active</td><td class="celldata"><?=$running ? 'Yes' : 'No';?></td></tr>
			<tr><td class="celltag"></td><td class="celldata"><button type="submit" class="formbtn" data-myext-action="refresh">Refresh</button></td></tr>
			<?php html_separator();?>
		</tbody>
	</table>
	<table class="area_data_settings">
		<colgroup><col class="area_data_settings_col_tag"><col class="area_data_settings_col_data"></colgroup>
		<thead><?php html_titleline2('Update',2);?></thead>
		<tbody>
			<tr><td class="celltag">Extension</td><td class="celldata">
				<b>Update</b> gets the last release of the extension published on GitHub. The settings are kept.
				<pre id="myext_progress" hidden="hidden"></pre>
			</td></tr>
			<?php html_separator();?>
		</tbody>
	</table>
	<table class="area_data_settings">
		<colgroup><col class="area_data_settings_col_tag"><col class="area_data_settings_col_data"></colgroup>
		<thead><?php html_titleline2('Uninstall',2);?></thead>
		<tbody>
			<tr><td class="celltag">Uninstall</td><td class="celldata">
				Stops the service, removes the menu and the start task.<br>
				<label><input type="checkbox" name="delete_folder" value="yes"> Also delete the folder of the extension</label>
			</td></tr>
		</tbody>
	</table>
	<div id="remarks">
		<div id="remark_note"><strong class="red">Note:</strong></div>
		<div>For general information visit the following link(s):</div>
		<div id="enumeration"><ul><li><a href="<?=$h($repository);?>" target="_blank" rel="noopener noreferrer">My Extension on GitHub: source code, releases and problems.</a></li></ul></div>
	</div>
	<div id="submit">
		<button type="submit" class="formbtn" data-myext-action="upgrade">Update</button>
		<button type="submit" class="formbtn" data-myext-action="uninstall">Uninstall</button>
	</div>
</div>

<?php include 'formend.inc';?>
</div><div class="area_data_pot"></div></form>
<script>
var myextTexts = <?=json_encode($texts,JSON_HEX_TAG);?>;
</script>
<script src="/ext/myext/myext.js?v=<?=(int)@filemtime(__DIR__ . '/ext/myext/myext.js');?>"></script>
<?php
include 'fend.inc';
