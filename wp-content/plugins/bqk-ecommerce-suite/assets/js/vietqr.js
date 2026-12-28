document.addEventListener('click', function (event) {
	var btn = event.target.closest('.bqk-copy-btn');
	if (!btn) {
		return;
	}
	var value = btn.getAttribute('data-copy');
	if (!value || !navigator.clipboard) {
		return;
	}
	var originalText = btn.textContent;
	navigator.clipboard.writeText(value).then(function () {
		btn.textContent = 'Đã chép';
		setTimeout(function () {
			btn.textContent = originalText;
		}, 1500);
	});
});
