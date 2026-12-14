<?php

namespace App\Controllers;

use App\Controllers\BaseController;

class DS extends BaseController
{
	protected $dsService;

	public function __construct()
	{
		helper(['form']);

		$this->dsService = service('ds');
	}

	public function index()
	{
		$perPage = max((int) ($this->request->getGet('perPage') ?? 10), 1);
		$filters = [
			'keyword'    => $this->request->getGet('keyword') ?? '',
			'resource'   => $this->request->getGet('resource') ?? '',
			'semester'   => $this->request->getGet('semester') ?? '',
			'teacher'    => $this->request->getGet('teacher') ?? '',
			'date_debut' => $this->request->getGet('date_debut') ?? '',
			'date_fin'   => $this->request->getGet('date_fin') ?? '',
		];

		$data = $this->dsService->getDonneesListe($filters, $perPage);

		return view('ds/index', $data);
	}

	public function detail($id = null)
	{
		if (!$id) {
			return redirect()->to('ds')->with('error', 'ID du DS non spécifié');
		}

		$perPage = max((int) ($this->request->getGet('perPage') ?? 10), 1);
		$keyword = $this->request->getGet('keyword') ?? '';

		$data = $this->dsService->getDetailsDs($id, $perPage, $keyword);
		if (!$data) {
			return redirect()->to('ds')->with('error', 'DS non trouvé');
		}

		return view('ds/detail', $data);
	}

	public function ajout()
	{
		$semester = $this->request->getGet('semester') ?? 'S1';

		$data = $this->dsService->getDonneesAjout($semester);

		return view('ds/ajout', $data);
	}

	public function save()
	{
		$codes = $this->dsService->getCodesValidation();

		$rules = [
			'semester' => 'required|in_list[' . implode(',', $codes['semestres']) .   ']',
			'resource' => 'required|in_list[' . implode(',', $codes['ressources']) .  ']',
			'teacher'  => 'required|in_list[' . implode(',', $codes['enseignants']) . ']',
			'type'     => 'required|in_list[' . implode(',', $codes['types']) .       ']',
		] + $this->reglesHoraire();

		if (!$this->validate($rules) || !$this->controlerHoraire()) {
			return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
		}

		$resultat = $this->dsService->creerDs($this->request->getPost());

		if (isset($resultat['erreur'])) {
			return redirect()->back()->withInput()->with('error', $resultat['erreur']);
		}

		return redirect()->to('ds/detail/' . $resultat['id_ds'])->with('success', 'DS ajouté avec succès');
	}

	public function modifier($id)
	{
		$data = $this->dsService->getDonneesModification($id);
		if (!$data) {
			return redirect()->to('DS')->with('error', 'DS non trouvé');
		}

		return view('ds/modifier', $data);
	}

	public function update($id)
	{
		$ds = $this->dsService->getDsAvecDetails($id);
		if (!$ds) {
			return redirect()->to('DS')->with('error', 'DS non trouvé');
		}

		$rules = [
			'type'     => 'required|in_list[MACHINE,PAPIER,ORAL]',
		] + $this->reglesHoraire();

		if (!$this->validate($rules) || !$this->controlerHoraire()) {
			$data = $this->dsService->getDonneesModification($id);
			$data['validation'] = $this->validator;

			return view('ds/modifier', $data);
		}

		$succes = $this->dsService->modifierDs($id, $ds, $this->request->getPost());
		if (!$succes) {
			return redirect()->back()->withInput()->with('error', 'Erreur lors de la modification du DS');
		}

		return redirect()->to('ds/detail/' . $id)->with('success', 'DS modifié avec succès');
	}

	public function supprimer ($id)
	{
		$resultat = $this->dsService->supprimerDs((int) $id);

		if (!$resultat) 
			return redirect()->to('ds')->with('error', 'Erreur lors de la suppression du DS');

		return redirect()->to('ds')->with('success', 'DS supprimé avec succès');
	}

	public function refuserRattrapage($id)
	{
		if (!$id) {
			return redirect()->to('ds')->with('error', 'ID du DS non spécifié');
		}

		$ds = $this->dsService->getDsAvecDetails($id);
		if (!$ds) {
			return redirect()->to('ds')->with('error', 'DS non trouvé');
		}
		// seul l'enseignant attitré au DS décide de son rattrapage
		if ($ds['enseignant_code'] !== session()->get('code')) {
			return redirect()->to('ds/detail/' . $id)->with('error', 'Seul l\'enseignant attitré peut gérer ce rattrapage.');
		}
		if (!empty($ds['id_rattrapage'])) {
			return redirect()->to('ds/detail/' . $id)->with('error', 'Un rattrapage est déjà programmé pour ce DS.');
		}

		if (!$this->validate(['commentaire' => 'permit_empty|max_length[500]'])) {
			return redirect()->to('ds/detail/' . $id)->with('error', 'Le commentaire ne doit pas dépasser 500 caractères.');
		}

		$commentaire = trim((string) $this->request->getPost('commentaire'));

		if ($this->dsService->refuserRattrapage($id, $commentaire)) {
			return redirect()->to('ds')->with('success', 'Rattrapage refusé avec succès. État du DS mis à jour.');
		}

		return redirect()->to('ds')->with('error', 'Erreur lors du refus du rattrapage.');
	}

	public function getRessourcesParSemestre()
	{
		$semester  = $this->request->getGet('semester');
		$resources = $this->dsService->getRessourcesParSemestre($semester);

		return $this->response->setJSON($resources);
	}

	public function getEnseignantsParRessource()
	{
		$resource = $this->request->getGet('resource');
		$result   = $this->dsService->getEnseignantsParRessource($resource);

		return $this->response->setJSON($result);
	}

	public function getEtudiantsParSemestre()
	{
		$semester = $this->request->getGet('semester');
		$keyword  = $this->request->getGet('keyword') ?? '';
		$students = $this->dsService->getEtudiantsParSemestre($semester, $keyword);

		return $this->response->setJSON($students);
	}

	/**
	 * Règles communes à l'ajout et à la modification d'un DS
	 */
	private function reglesHoraire(): array
	{
		return [
			'date'             => 'required|valid_date',
			'start'            => 'required|regex_match[/^(?:[01]\d|2[0-3]):[0-5]\d$/]',
			'duration_hours'   => 'required|is_natural|less_than_equal_to[11]',
			'duration_minutes' => 'required|is_natural|less_than_equal_to[59]',
		];
	}

	/**
	 * Règles métier liées aux horaires, vérifiées une fois les formats validés
	 */
	private function controlerHoraire(): bool
	{
		$erreurs = $this->dsService->verifierHoraire($this->request->getPost());

		foreach ($erreurs as $champ => $message) {
			$this->validator->setError($champ, $message);
		}

		return $erreurs === [];
	}
}
