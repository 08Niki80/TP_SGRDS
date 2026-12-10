function filterStudents() {
	const searchInput = document.getElementById('student-search').value.toLowerCase();
	const tbody = document.getElementById('students-tbody');
	const rows = tbody.getElementsByTagName('tr');

	for (let i = 0; i < rows.length; i++) {
		const row = rows[i];
		if (row.classList.contains('empty-row')) continue;

		const text = row.textContent.toLowerCase();

		if (text.includes(searchInput)) {
			row.style.display = '';
		} else {
			row.style.display = 'none';
		}
	}
}


const sallesParType = {
    MACHINE: ['712', '715', '718', '720', '722', '724', '727', '729', '731'],
    PAPIER:  ['619', '621'],
    ORAL:    ['602', '604', '617', '618', '702', '705', '706', '712', '715', '718', '720', '722', '724', '727', '729', '731']
};

document.addEventListener('DOMContentLoaded', function () 
{
	const selectType = document.getElementById('type');
	const selectSalle = document.getElementById('room');

	function chargerSalles(salleInitiale = '') 
	{
		const salles = sallesParType[selectType.value] || [];
		selectSalle.innerHTML = '<option value="">Choisir une salle</option>';

		salles.forEach(salle => 
		{
			const selected = (salle === salleInitiale) ? 'selected' : '';
			selectSalle.innerHTML += `<option value="${salle}" ${selected}>${salle}</option>`;
		});
	}

	chargerSalles(selectSalle.dataset.actuelle);

	selectType.addEventListener('change', () => chargerSalles());
});