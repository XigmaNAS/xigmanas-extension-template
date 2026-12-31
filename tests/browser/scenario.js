// what a person does with the page; each line of the result is one thing which was seen
$(window).on('load',async function() {
	var seen = {};
	var wait = function(milliseconds) { return new Promise(function(done) { setTimeout(done,milliseconds); }); };
	var text = function(selector) { return $(selector).text().replace(/\s+/g,' ').trim(); };
	var visible = function() { return $('div[data-myext-tab]:visible').attr('data-myext-tab'); };
	try {
		window.neverReloaded = true;
		await wait(500);
		seen.tab_at_start = visible();
		$('.myext-sidebar a[href="#maintenance"]')[0].click();
		seen.tab_clicked = visible();
		$('[data-myext-action="refresh"]')[0].click();
		await wait(800);
		seen.version = text('#myext_version');
		seen.never_reloaded = window.neverReloaded === true;
	} catch(error) {
		seen.error = String(error.stack || error);
	}
	$('<pre id="seen"></pre>').text(btoa(unescape(encodeURIComponent(JSON.stringify(seen))))).appendTo('body');
});
