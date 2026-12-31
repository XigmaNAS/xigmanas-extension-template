// tabs without loading the page again, the log and the maintenance buttons
$(function() {
	var texts = myextTexts;
	var show = function(name) {
		if($('[data-myext-tab="' + name + '"]').length === 0) {
			name = 'settings';
		}
		$('[data-myext-tab]').each(function() {
			$(this).prop('hidden',$(this).attr('data-myext-tab') !== name);
		});
		$('#tabnav a').each(function() {
			var mine = $(this).attr('href') === '#' + name;
			$(this).parent().toggleClass('tabact',mine).toggleClass('tabinact',!mine);
		});
	};
	$('#tabnav a').on('click',function(event) {
		event.preventDefault();
		// XigmaNAS shows its spinner on a click in a tab bar, it waits for a new page
		event.stopPropagation();
		history.replaceState(null,'',$(this).attr('href'));
		show($(this).attr('href').substring(1));
	});
	show(window.location.hash.substring(1));

	// the log follows the file while it is shown
	setInterval(function() {
		if(document.hidden || $('[data-myext-tab="log"]').prop('hidden')) {
			return;
		}
		fetch('myext_ext.php?refresh=1',{ credentials: 'same-origin' }).then(function(response) {
			return response.json();
		}).then(function(reply) {
			var element = $('#myext_log');
			if(reply.log !== undefined && element.text() !== reply.log) {
				element.text(reply.log);
			}
		}).catch(function() {});
	},5000);

	var progress = $('#myext_progress');
	var say = function(text) {
		progress.text(text).prop('hidden',false);
	};
	var ask = function(action) {
		var data = new FormData(document.getElementById('iform'));
		data.set('maintenance',action);
		return fetch('myext_ext.php',{ method: 'POST',body: data,credentials: 'same-origin' }).then(function(response) {
			if(!response.ok) {
				throw new Error(response.status);
			}
			return response.json();
		});
	};
	var busy = function(on) {
		$('[data-myext-action]').prop('disabled',on);
	};
	var failed = function() {
		busy(false);
		say(texts.silent);
	};
	// the version in use, red when there is a newer one
	var version = function() {
		var cell = $('#myext_version'), before = cell.text();
		cell.text(texts.checking).css({ color: '', fontWeight: '' });
		return ask('version').then(function(reply) {
			var old = reply.offered !== '-' && reply.offered !== reply.used;
			var text = reply.offered === '-' ? texts.unknown : (old ? texts.newer : texts.current);
			cell.text(text.replace('%s',reply.used).replace('%s',reply.offered)).css({ color: old ? '#c00000' : '', fontWeight: old ? 'bold' : '' });
		}).catch(function() {
			cell.text(before);
		});
	};
	var follow = function(misses) {
		var again = function() {
			if(misses < 180) {
				follow(misses + 1);
			} else {
				failed();
			}
		};
		setTimeout(function() {
			ask('status').then(function(status) {
				say(status.log || texts.starting);
				if(status.state === 'done') {
					setTimeout(function() { window.location.reload(); },4000);
				} else if(status.state === 'current' || status.state === 'error') {
					busy(false);
				} else {
					again();
				}
			}).catch(again);
		},1000);
	};
	$('[data-myext-action]').on('click',function(event) {
		event.preventDefault();
		var action = $(this).attr('data-myext-action');
		if(action === 'refresh') {
			busy(true);
			version().then(function() { busy(false); });
			return;
		}
		if(action === 'uninstall' && !window.confirm(texts.confirm)) {
			return;
		}
		busy(true);
		ask(action).then(function() {
			if(action === 'uninstall') {
				say(texts.removing);
				setTimeout(function() { window.location.href = 'index.php'; },10000);
			} else {
				say(texts.starting);
				follow(0);
			}
		}).catch(failed);
	});
	version();
});
