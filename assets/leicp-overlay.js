(function () {
	'use strict';

	if (
		typeof window.leicpOverlay === 'object' &&
		window.leicpOverlay !== null &&
		typeof window.leicpOverlay.title === 'string' &&
		window.leicpOverlay.title.length > 0
	) {
		document.title = window.leicpOverlay.title;
	}
})();
