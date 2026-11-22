// zoombox
const tbody = document.getElementById('medias-table-tbody');
if(tbody) {
	const dlgZoombox = document.getElementById("dlgZoombox");
	const zoomboxImg = document.querySelector('#dlgZoombox img');
	tbody.addEventListener('click', function(event) {
		if(event.target.classList.contains('thumb') && event.target.tagName ==  'IMG') {
			let src;
			event.preventDefault();
			if(typeof event.target.dataset.img != 'undefined') {
				src = event.target.dataset.img;
			} else {
				src = event.target.src.replace(/\/.thumbs?\b/, '');
			}
			const title = src.replace(/.*\/([^\/]*)$/, '$1');
			zoomboxImg.src = src;
			zoomboxImg.alt = title;
			zoomboxImg.title = title;
			if(event.target.classList.contains('svg')){
				zoomboxImg.classList.add('svg');
			}
			dlgZoombox.showModal();
			return;
		}

		if(event.target.hasAttribute('data-copy')) {
			event.preventDefault();
			const aux = document.getElementById('clipboard');
			if(aux == null) {
				console.error('#clipboard element not found');
				return;
			}

			aux.style.display = 'initial';
			aux.value = event.target.dataset.copy;
			aux.select();
			document.execCommand('copy');
			const notice = event.target.firstElementChild;
			notice.style.display = 'inline-block';
			var t = setTimeout(function() {
				aux.value = '';
				notice.style.display = 'none';
				clearTimeout(t);
			}, 1000);
			aux.value = '';
			aux.style.display = 'none';
			return;
		}

		if(event.target.hasAttribute('data-rename')) {
			event.preventDefault();
			document.getElementById('id_oldname').value = event.target.dataset.rename;
			const dlgRenameFile = document.getElementById('dlgRenameFile');
			dlgRenameFile.showModal();
			return;
		}
	});
}

Array.from(document.querySelectorAll('form .toggle_divs')).forEach((el)=> {
	el.addEventListener('click', (ev)=>{
		ev.preventDefault();
		const toggle = document.getElementById('id_toggle');
		toggle.checked = !toggle.checked;
	});
});

// https://stackoverflow.com/questions/14267781/sorting-html-table-with-javascript
const mediasHeader = document.querySelector('#medias-table thead tr:first-of-type');
if(mediasHeader) {
	const sortMedias = mediasHeader.closest('form').elements.sort_medias;
	const key = sortMedias.value.replace(/^-+/, '');
	Array.from(mediasHeader.cells).forEach((el) => {
		if(el.hasAttribute('data-key')) {
			if(el.dataset.key != key) {
				el.classList.remove('sorted');
			} else {
				el.classList.add('sorted');
				if(sortMedias.value[0] != '-') {
					el.classList.remove('reverse');
				} else {
					el.classList.add('reverse');
				}
			}
		}
	});
	mediasHeader.addEventListener('click', (ev) => {
		if(ev.target.hasAttribute('data-key')) {
			ev.preventDefault();
			const colNumber = ev.target.cellIndex;
			let reverse = 1;
			if(ev.target.classList.contains('sorted')) {
				if(ev.target.classList.contains('reverse')) {
					ev.target.classList.remove('reverse');
				} else {
					ev.target.classList.add('reverse');
					reverse = -1;
				}
			} else {
				const cell = mediasHeader.querySelector('th.sorted');
				if(cell) {
					cell.classList.remove('sorted');
				}
				ev.target.classList.add('sorted');
			}
			const tbody = document.getElementById('medias-table-tbody');
			const arr = Array.from(tbody.rows);
			arr.sort((row1, row2) => {
				const cell1 = row1.cells[colNumber];
				const cell2 = row2.cells[colNumber];
				const val1 = cell1.hasAttribute('data-sort') ? cell1.getAttribute('data-sort') : cell1.textContent;
				const val2 = cell2.hasAttribute('data-sort') ? cell2.getAttribute('data-sort') : cell2.textContent;
				// console.log(val1 + ' - ' + val2);
				return reverse * (isNaN(val1) ? val1.localeCompare(val2) : (val1 - val2));
			});
			arr.forEach((row) => {
				tbody.appendChild(row);
			});

			const keysort = ((reverse == -1) ? '-' : '') + ev.target.dataset.key;
			console.log(keysort);
			sortMedias.value = keysort;
		}
	});
}

const inputFilter = document.getElementById('medias-search');
if(inputFilter) {
	function plugFilter() {
		const filter = inputFilter.value.trim().toLowerCase();
		const tbody = document.querySelector('#medias-table tbody');
		Array.from(tbody.rows).forEach((row) => {
			if(row.cells[2].textContent.toLowerCase().indexOf(filter) >= 0) {
				row.classList.add('hidden');
			} else {
				row.classList.remove('hidden');
			}
		});
		if (typeof(Storage) !== "undefined" && filter !== "undefined") {
			localStorage.setItem("medias_search", filter);
		}
	}

	if (typeof(Storage) !== "undefined" && localStorage.getItem("medias_search") !== "undefined") {
		inputFilter.value = localStorage.getItem("medias_search");
		plugFilter();
	}
}
